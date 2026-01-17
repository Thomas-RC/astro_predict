use candle_core::{DType, Device, Tensor};
use candle_nn::{Linear, Module, VarBuilder, VarMap};
use std::path::Path;

use crate::AppError;

/// Number of input features for the MLP model
/// - 80 features for one-hot encoding of previous draw numbers
/// - 7 features for day of week (one-hot)
/// - 2 features for time slot (afternoon/evening)
/// - 1 feature for normalized week of year
const INPUT_SIZE: usize = 90;

/// Output size - probability for each number 1-80
const OUTPUT_SIZE: usize = 80;

/// Hidden layer size
const HIDDEN_SIZE: usize = 128;

/// MLP model for lottery number prediction
/// Architecture: Input(90) -> Hidden(128) -> ReLU -> Output(80) -> Softmax
pub struct OracleBrain {
    layer1: Linear,
    layer2: Linear,
}

impl OracleBrain {
    /// Create a new model with random weights (for demo/fallback)
    pub fn new(device: &Device) -> Result<Self, candle_core::Error> {
        let varmap = VarMap::new();
        let vb = VarBuilder::from_varmap(&varmap, DType::F32, device);

        let layer1 = candle_nn::linear(INPUT_SIZE, HIDDEN_SIZE, vb.pp("layer1"))?;
        let layer2 = candle_nn::linear(HIDDEN_SIZE, OUTPUT_SIZE, vb.pp("layer2"))?;

        Ok(Self { layer1, layer2 })
    }

    /// Load model from a safetensors file
    pub fn load<P: AsRef<Path>>(path: P, device: &Device) -> Result<Self, candle_core::Error> {
        let mut varmap = VarMap::new();
        varmap.load(path)?;
        let vb = VarBuilder::from_varmap(&varmap, DType::F32, device);

        let layer1 = candle_nn::linear(INPUT_SIZE, HIDDEN_SIZE, vb.pp("layer1"))?;
        let layer2 = candle_nn::linear(HIDDEN_SIZE, OUTPUT_SIZE, vb.pp("layer2"))?;

        Ok(Self { layer1, layer2 })
    }

    /// Load model from file if exists, otherwise create with random weights
    pub fn load_or_new<P: AsRef<Path>>(path: P, device: &Device) -> Result<Self, candle_core::Error> {
        if path.as_ref().exists() {
            tracing::info!("Loading trained model from {:?}", path.as_ref());
            Self::load(path, device)
        } else {
            tracing::warn!("Model file not found, using random weights (demo mode)");
            Self::new(device)
        }
    }

    /// Forward pass through the network
    pub fn forward(&self, x: &Tensor) -> Result<Tensor, candle_core::Error> {
        let x = self.layer1.forward(x)?;
        let x = x.relu()?;
        let x = self.layer2.forward(&x)?;
        // Apply softmax to get probabilities
        candle_nn::ops::softmax(&x, 1)
    }
}

/// Encode input features into a tensor
fn encode_features(
    prev_draw: &[u8],
    day_of_week: u8,
    week_of_year: u8,
    time_slot: &str,
) -> Result<Vec<f32>, AppError> {
    let mut features = vec![0.0f32; INPUT_SIZE];

    // One-hot encode previous draw numbers (indices 0-79)
    for &num in prev_draw {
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
        _ => features[87] = 1.0, // default to afternoon
    }

    // Normalized week of year (index 89)
    features[89] = (week_of_year as f32) / 53.0;

    Ok(features)
}

/// Run prediction using a pre-loaded model
pub fn predict_with_model(
    model: &OracleBrain,
    prev_draw: &[u8],
    day_of_week: u8,
    week_of_year: u8,
    time_slot: &str,
) -> Result<Vec<f32>, AppError> {
    let device = Device::Cpu;

    // Encode features
    let features = encode_features(prev_draw, day_of_week, week_of_year, time_slot)?;

    // Create input tensor
    let input = Tensor::from_vec(features, (1, INPUT_SIZE), &device)
        .map_err(|e| AppError::Model(format!("Failed to create input tensor: {}", e)))?;

    // Run inference
    let output = model
        .forward(&input)
        .map_err(|e| AppError::Model(format!("Forward pass failed: {}", e)))?;

    // Extract probabilities
    let scores: Vec<f32> = output
        .squeeze(0)
        .map_err(|e| AppError::Model(format!("Failed to squeeze output: {}", e)))?
        .to_vec1()
        .map_err(|e| AppError::Model(format!("Failed to convert output: {}", e)))?;

    Ok(scores)
}

/// Run prediction (creates new model each time - for backwards compatibility)
#[deprecated(note = "Use predict_with_model with a pre-loaded model instead")]
pub fn predict(
    prev_draw: &[u8],
    day_of_week: u8,
    week_of_year: u8,
    time_slot: &str,
) -> Result<Vec<f32>, AppError> {
    let device = Device::Cpu;
    let model = OracleBrain::new(&device)
        .map_err(|e| AppError::Model(format!("Failed to create model: {}", e)))?;
    predict_with_model(&model, prev_draw, day_of_week, week_of_year, time_slot)
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn test_encode_features() {
        let features = encode_features(&[1, 2, 3, 4, 5], 1, 1, "afternoon").unwrap();
        assert_eq!(features.len(), INPUT_SIZE);

        // Check one-hot encoding of numbers
        assert_eq!(features[0], 1.0); // number 1
        assert_eq!(features[4], 1.0); // number 5
        assert_eq!(features[5], 0.0); // number 6 not selected

        // Check day of week
        assert_eq!(features[80], 1.0); // Monday

        // Check time slot
        assert_eq!(features[87], 1.0); // afternoon
    }

    #[test]
    fn test_predict() {
        let scores = predict(&[10, 20, 30, 40, 50], 3, 25, "evening").unwrap();
        assert_eq!(scores.len(), OUTPUT_SIZE);

        // All scores should be valid probabilities
        for score in &scores {
            assert!(*score >= 0.0 && *score <= 1.0);
        }

        // Sum should be approximately 1 (softmax output)
        let sum: f32 = scores.iter().sum();
        assert!((sum - 1.0).abs() < 0.01);
    }
}
