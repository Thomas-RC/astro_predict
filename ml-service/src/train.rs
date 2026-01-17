//! Training module for OracleBrain model
//!
//! Loads historical lottery data from database or file and trains the MLP model.

use candle_core::{DType, Device, Tensor};
use candle_nn::{linear, ops, AdamW, Linear, Module, Optimizer, ParamsAdamW, VarBuilder, VarMap};
use chrono::{Datelike, NaiveDate};
use indicatif::{ProgressBar, ProgressStyle};
use rand::seq::SliceRandom;
use rand::thread_rng;
use std::fs;
use std::path::Path;

/// Model architecture constants
pub const INPUT_SIZE: usize = 90;
pub const HIDDEN_SIZE: usize = 128;
pub const OUTPUT_SIZE: usize = 80;

/// Training hyperparameters
pub const LEARNING_RATE: f64 = 0.001; // AdamW works better with lower LR
pub const EPOCHS: usize = 100;
pub const BATCH_SIZE: usize = 32;
pub const VALIDATION_SPLIT: f32 = 0.1;
pub const EARLY_STOPPING_PATIENCE: usize = 10;

/// A single draw record from historical data
#[derive(Debug, Clone)]
pub struct DrawRecord {
    pub date: String,
    pub numbers: Vec<u8>,
    pub time_slot: Option<String>,
}

/// Training sample with input features and target
#[derive(Debug, Clone)]
pub struct TrainingSample {
    pub features: Vec<f32>,
    pub target: Vec<f32>,
}

/// Parse the ml.txt file format
/// Format: "1. 18.03.1996 4,9,10,16,21,22,23,26,27,34,35,41,42,48,62,66,68,73,76,78"
pub fn load_draws_from_file<P: AsRef<Path>>(path: P) -> Result<Vec<DrawRecord>, String> {
    let content = fs::read_to_string(path).map_err(|e| format!("Failed to read file: {}", e))?;

    let mut draws = Vec::new();

    for line in content.lines() {
        let line = line.trim();
        if line.is_empty() {
            continue;
        }

        // Parse format: "1. 18.03.1996 4,9,10,16,21,..."
        let parts: Vec<&str> = line.splitn(3, ' ').collect();
        if parts.len() < 3 {
            continue;
        }

        let date = parts[1].to_string();
        let numbers_str = parts[2];

        let numbers: Vec<u8> = numbers_str
            .split(',')
            .filter_map(|s| s.trim().parse().ok())
            .collect();

        if numbers.len() >= 20 {
            draws.push(DrawRecord { date, numbers, time_slot: None });
        }
    }

    Ok(draws)
}

/// Load draws from MySQL/MariaDB database
#[cfg(feature = "database")]
pub async fn load_draws_from_database(database_url: &str) -> Result<Vec<DrawRecord>, String> {
    use sqlx::mysql::MySqlPoolOptions;
    use sqlx::Row;

    let pool = MySqlPoolOptions::new()
        .max_connections(5)
        .connect(database_url)
        .await
        .map_err(|e| format!("Failed to connect to database: {}", e))?;

    let rows = sqlx::query(
        "SELECT draw_date, time_slot, numbers FROM draws ORDER BY draw_date ASC, time_slot ASC"
    )
    .fetch_all(&pool)
    .await
    .map_err(|e| format!("Failed to fetch draws: {}", e))?;

    let mut draws = Vec::new();

    for row in rows {
        let draw_date: NaiveDate = row.get("draw_date");
        let time_slot: String = row.get("time_slot");

        // Numbers stored as LONGTEXT/BLOB - read as bytes and convert to string
        let numbers_bytes: Vec<u8> = row.get("numbers");
        let numbers_json = String::from_utf8(numbers_bytes)
            .map_err(|e| format!("Failed to decode numbers as UTF-8: {}", e))?;

        // Parse JSON array of numbers
        let numbers: Vec<u8> = serde_json::from_str(&numbers_json)
            .map_err(|e| format!("Failed to parse numbers JSON: {}", e))?;

        if numbers.len() >= 20 {
            draws.push(DrawRecord {
                date: draw_date.format("%d.%m.%Y").to_string(),
                numbers,
                time_slot: Some(time_slot),
            });
        }
    }

    pool.close().await;

    Ok(draws)
}

/// Extract day of week and week of year from date string (DD.MM.YYYY)
fn parse_date_features(date: &str) -> (u8, u8) {
    let parts: Vec<&str> = date.split('.').collect();
    if parts.len() != 3 {
        return (1, 1); // default Monday, week 1
    }

    let day: u32 = parts[0].parse().unwrap_or(1);
    let month: u32 = parts[1].parse().unwrap_or(1);
    let year: i32 = parts[2].parse().unwrap_or(2000);

    // Use chrono for accurate date calculations
    if let Some(date) = NaiveDate::from_ymd_opt(year, month, day) {
        let day_of_week = date.weekday().num_days_from_monday() as u8 + 1; // 1=Monday, 7=Sunday
        let week_of_year = date.iso_week().week() as u8;
        (day_of_week, week_of_year)
    } else {
        (1, 1) // fallback
    }
}

/// Determine time slot based on draw index for the day
fn get_time_slot(draw_index: usize) -> &'static str {
    if draw_index % 2 == 0 {
        "afternoon"
    } else {
        "evening"
    }
}

/// Encode input features into a vector
pub fn encode_features(prev_draw: &[u8], day_of_week: u8, week_of_year: u8, time_slot: &str) -> Vec<f32> {
    let mut features = vec![0.0f32; INPUT_SIZE];

    // One-hot encode previous draw numbers (indices 0-79)
    for &num in prev_draw.iter().take(5) {
        if num >= 1 && num <= 80 {
            features[(num - 1) as usize] = 1.0;
        }
    }

    // One-hot encode day of week (indices 80-86)
    if day_of_week >= 1 && day_of_week <= 7 {
        features[79 + day_of_week as usize] = 1.0;
    }

    // Encode time slot (indices 87-88)
    match time_slot {
        "afternoon" => features[87] = 1.0,
        "evening" => features[88] = 1.0,
        _ => features[87] = 1.0,
    }

    // Normalized week of year (index 89)
    features[89] = (week_of_year as f32) / 53.0;

    features
}

/// Create target vector from actual draw numbers
/// Uses soft labels: higher weight for actual numbers
pub fn encode_target(numbers: &[u8]) -> Vec<f32> {
    let mut target = vec![0.0f32; OUTPUT_SIZE];

    // Set actual drawn numbers with higher probability
    for &num in numbers.iter().take(20) {
        if num >= 1 && num <= 80 {
            target[(num - 1) as usize] = 1.0;
        }
    }

    // Normalize to sum to 1 (probability distribution)
    let sum: f32 = target.iter().sum();
    if sum > 0.0 {
        for t in &mut target {
            *t /= sum;
        }
    }

    target
}

/// Convert draws into training samples
/// Each sample uses the previous draw to predict the next one
pub fn create_training_samples(draws: &[DrawRecord]) -> Vec<TrainingSample> {
    let mut samples = Vec::new();

    for i in 1..draws.len() {
        let prev_draw = &draws[i - 1];
        let curr_draw = &draws[i];

        let (day_of_week, week_of_year) = parse_date_features(&curr_draw.date);

        // Use actual time_slot from database if available, otherwise infer from index
        let time_slot = curr_draw.time_slot.as_deref().unwrap_or_else(|| get_time_slot(i));

        let features = encode_features(
            &prev_draw.numbers[..5.min(prev_draw.numbers.len())],
            day_of_week,
            week_of_year,
            time_slot,
        );

        let target = encode_target(&curr_draw.numbers);

        samples.push(TrainingSample { features, target });
    }

    samples
}

/// Trainable MLP model
pub struct TrainableModel {
    pub varmap: VarMap,
    pub layer1: Linear,
    pub layer2: Linear,
}

impl TrainableModel {
    pub fn new(device: &Device) -> Result<Self, candle_core::Error> {
        let varmap = VarMap::new();
        let vb = VarBuilder::from_varmap(&varmap, DType::F32, device);

        let layer1 = linear(INPUT_SIZE, HIDDEN_SIZE, vb.pp("layer1"))?;
        let layer2 = linear(HIDDEN_SIZE, OUTPUT_SIZE, vb.pp("layer2"))?;

        Ok(Self {
            varmap,
            layer1,
            layer2,
        })
    }

    pub fn forward(&self, x: &Tensor) -> Result<Tensor, candle_core::Error> {
        let x = self.layer1.forward(x)?;
        let x = x.relu()?;
        let x = self.layer2.forward(&x)?;
        ops::softmax(&x, 1)
    }

    /// Save model weights to safetensors format
    pub fn save<P: AsRef<Path>>(&self, path: P) -> Result<(), String> {
        self.varmap
            .save(path)
            .map_err(|e| format!("Failed to save model: {}", e))
    }
}

/// Compute cross-entropy loss
fn compute_loss(output: &Tensor, target: &Tensor) -> Result<Tensor, String> {
    // Add small epsilon to avoid log(0)
    let eps = 1e-7f64;
    let output_clamped = output
        .clamp(eps, 1.0 - eps)
        .map_err(|e| format!("Clamp failed: {}", e))?;

    let log_output = output_clamped
        .log()
        .map_err(|e| format!("Log failed: {}", e))?;

    let loss = (target * &log_output)
        .map_err(|e| format!("Multiplication failed: {}", e))?
        .neg()
        .map_err(|e| format!("Negation failed: {}", e))?
        .sum_all()
        .map_err(|e| format!("Sum failed: {}", e))?;

    Ok(loss)
}

/// Evaluate model on validation set (no gradient computation)
fn evaluate(
    model: &TrainableModel,
    samples: &[TrainingSample],
    batch_size: usize,
    device: &Device,
) -> Result<f32, String> {
    let mut total_loss = 0.0;
    let mut batch_count = 0;

    for batch_start in (0..samples.len()).step_by(batch_size) {
        let batch_end = (batch_start + batch_size).min(samples.len());
        let batch_samples = &samples[batch_start..batch_end];
        let batch_len = batch_samples.len();

        let batch_features: Vec<f32> = batch_samples.iter().flat_map(|s| s.features.clone()).collect();
        let batch_targets: Vec<f32> = batch_samples.iter().flat_map(|s| s.target.clone()).collect();

        let input = Tensor::from_vec(batch_features, (batch_len, INPUT_SIZE), device)
            .map_err(|e| format!("Input tensor error: {}", e))?;
        let target = Tensor::from_vec(batch_targets, (batch_len, OUTPUT_SIZE), device)
            .map_err(|e| format!("Target tensor error: {}", e))?;

        let output = model.forward(&input).map_err(|e| format!("Forward error: {}", e))?;
        let loss = compute_loss(&output, &target)?;
        let loss_val: f32 = loss.to_scalar().map_err(|e| format!("Loss error: {}", e))?;

        total_loss += loss_val;
        batch_count += 1;
    }

    Ok(total_loss / batch_count as f32)
}

/// Train the model on the given samples with AdamW optimizer and early stopping
pub fn train(
    samples: &[TrainingSample],
    epochs: usize,
    learning_rate: f64,
    batch_size: usize,
    device: &Device,
) -> Result<TrainableModel, String> {
    // Split into train/validation sets
    let split_idx = ((1.0 - VALIDATION_SPLIT) * samples.len() as f32) as usize;
    let (train_samples, val_samples) = samples.split_at(split_idx);

    let model = TrainableModel::new(device).map_err(|e| format!("Failed to create model: {}", e))?;

    // AdamW optimizer with weight decay for regularization
    let adam_params = ParamsAdamW {
        lr: learning_rate,
        beta1: 0.9,
        beta2: 0.999,
        eps: 1e-8,
        weight_decay: 0.01,
    };

    let mut optimizer = AdamW::new(model.varmap.all_vars(), adam_params)
        .map_err(|e| format!("Failed to create optimizer: {}", e))?;

    let mut rng = thread_rng();
    let mut indices: Vec<usize> = (0..train_samples.len()).collect();

    // Early stopping state
    let mut best_val_loss = f32::INFINITY;
    let mut patience_counter = 0;
    let mut best_epoch = 0;

    println!("Starting training with AdamW optimizer");
    println!("  Train samples: {}", train_samples.len());
    println!("  Validation samples: {}", val_samples.len());
    println!("  Epochs: {}, Batch size: {}, Learning rate: {}", epochs, batch_size, learning_rate);
    println!("  Early stopping patience: {}", EARLY_STOPPING_PATIENCE);
    println!();

    let progress = ProgressBar::new(epochs as u64);
    progress.set_style(
        ProgressStyle::default_bar()
            .template("[{elapsed_precise}] {bar:40.cyan/blue} {pos}/{len} | train: {msg}")
            .unwrap(),
    );

    for epoch in 0..epochs {
        indices.shuffle(&mut rng);

        let mut epoch_loss = 0.0;
        let mut batch_count = 0;

        // Training loop
        for batch_start in (0..train_samples.len()).step_by(batch_size) {
            let batch_end = (batch_start + batch_size).min(train_samples.len());
            let batch_indices = &indices[batch_start..batch_end];

            let batch_features: Vec<f32> = batch_indices
                .iter()
                .flat_map(|&i| train_samples[i].features.clone())
                .collect();

            let batch_targets: Vec<f32> = batch_indices
                .iter()
                .flat_map(|&i| train_samples[i].target.clone())
                .collect();

            let batch_len = batch_indices.len();

            let input = Tensor::from_vec(batch_features, (batch_len, INPUT_SIZE), device)
                .map_err(|e| format!("Failed to create input tensor: {}", e))?;

            let target = Tensor::from_vec(batch_targets, (batch_len, OUTPUT_SIZE), device)
                .map_err(|e| format!("Failed to create target tensor: {}", e))?;

            let output = model.forward(&input).map_err(|e| format!("Forward pass failed: {}", e))?;
            let loss_tensor = compute_loss(&output, &target)?;

            let loss_val: f32 = loss_tensor
                .to_scalar()
                .map_err(|e| format!("Failed to get loss value: {}", e))?;

            epoch_loss += loss_val;
            batch_count += 1;

            optimizer
                .backward_step(&loss_tensor)
                .map_err(|e| format!("Backward step failed: {}", e))?;
        }

        let avg_train_loss = epoch_loss / batch_count as f32;

        // Validation
        let val_loss = evaluate(&model, val_samples, batch_size, device)?;

        progress.set_message(format!("{:.4} | val: {:.4}", avg_train_loss, val_loss));
        progress.inc(1);

        // Early stopping check
        if val_loss < best_val_loss {
            best_val_loss = val_loss;
            best_epoch = epoch + 1;
            patience_counter = 0;
        } else {
            patience_counter += 1;
            if patience_counter >= EARLY_STOPPING_PATIENCE {
                println!();
                println!("Early stopping at epoch {} (best: epoch {} with val_loss {:.6})",
                         epoch + 1, best_epoch, best_val_loss);
                break;
            }
        }

        if (epoch + 1) % 10 == 0 {
            println!();
            println!(
                "Epoch {}/{}: train_loss={:.6}, val_loss={:.6} (best: {:.6} @ epoch {})",
                epoch + 1, epochs, avg_train_loss, val_loss, best_val_loss, best_epoch
            );
        }
    }

    progress.finish_with_message(format!("Complete! Best val_loss: {:.4} @ epoch {}", best_val_loss, best_epoch));

    Ok(model)
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn test_parse_date_features() {
        let (dow, woy) = parse_date_features("18.03.1996");
        assert!(dow >= 1 && dow <= 7);
        assert!(woy >= 1 && woy <= 53);
    }

    #[test]
    fn test_encode_features() {
        let features = encode_features(&[1, 2, 3, 4, 5], 1, 1, "afternoon");
        assert_eq!(features.len(), INPUT_SIZE);
        assert_eq!(features[0], 1.0); // number 1
        assert_eq!(features[80], 1.0); // Monday
        assert_eq!(features[87], 1.0); // afternoon
    }

    #[test]
    fn test_encode_target() {
        let target = encode_target(&[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20]);
        assert_eq!(target.len(), OUTPUT_SIZE);

        let sum: f32 = target.iter().sum();
        assert!((sum - 1.0).abs() < 0.001);
    }
}
