//! Training binary for OracleBrain model
//!
//! Usage:
//!   # Train from file
//!   cargo run --bin train -- --data ml.txt --output model.safetensors
//!
//!   # Train from database (requires --features database)
//!   cargo run --bin train --features database -- --db "mysql://user:pass@host/db"
//!
//!   # GPU training
//!   cargo run --bin train --features cuda -- --gpu --data ml.txt

use candle_core::Device;
use std::env;
use std::path::PathBuf;
use std::process;

// Import training module from the library
use ml_service::train::{
    create_training_samples, load_draws_from_file, train, BATCH_SIZE, EPOCHS, LEARNING_RATE,
};

#[cfg(feature = "database")]
use ml_service::train::load_draws_from_database;

fn main() {
    let args: Vec<String> = env::args().collect();

    let mut data_path: Option<PathBuf> = None;
    let mut database_url: Option<String> = None;
    let mut output_path = PathBuf::from("model.safetensors");
    let mut epochs = EPOCHS;
    let mut learning_rate = LEARNING_RATE;
    let mut batch_size = BATCH_SIZE;
    let mut use_gpu = false;

    // Simple argument parsing
    let mut i = 1;
    while i < args.len() {
        match args[i].as_str() {
            "--data" | "-d" => {
                i += 1;
                if i < args.len() {
                    data_path = Some(PathBuf::from(&args[i]));
                }
            }
            "--db" | "--database" => {
                i += 1;
                if i < args.len() {
                    database_url = Some(args[i].clone());
                }
            }
            "--output" | "-o" => {
                i += 1;
                if i < args.len() {
                    output_path = PathBuf::from(&args[i]);
                }
            }
            "--epochs" | "-e" => {
                i += 1;
                if i < args.len() {
                    epochs = args[i].parse().unwrap_or(EPOCHS);
                }
            }
            "--lr" => {
                i += 1;
                if i < args.len() {
                    learning_rate = args[i].parse().unwrap_or(LEARNING_RATE);
                }
            }
            "--batch" | "-b" => {
                i += 1;
                if i < args.len() {
                    batch_size = args[i].parse().unwrap_or(BATCH_SIZE);
                }
            }
            "--gpu" | "-g" => {
                use_gpu = true;
            }
            "--help" | "-h" => {
                print_usage();
                process::exit(0);
            }
            _ => {
                eprintln!("Unknown argument: {}", args[i]);
                print_usage();
                process::exit(1);
            }
        }
        i += 1;
    }

    // Validate data source
    if database_url.is_none() && data_path.is_none() {
        data_path = Some(PathBuf::from("ml.txt"));
    }

    println!("=== OracleBrain Training ===");
    if let Some(ref db_url) = database_url {
        // Mask password in output
        let display_url = mask_password(db_url);
        println!("Data source: Database ({})", display_url);
    } else if let Some(ref path) = data_path {
        println!("Data source: File ({:?})", path);
    }
    println!("Output file: {:?}", output_path);
    println!();

    // Load data from database or file
    let draws = if let Some(ref db_url) = database_url {
        #[cfg(feature = "database")]
        {
            println!("Loading draws from database...");
            let rt = tokio::runtime::Runtime::new().expect("Failed to create async runtime");
            match rt.block_on(load_draws_from_database(db_url)) {
                Ok(d) => d,
                Err(e) => {
                    eprintln!("Error loading data from database: {}", e);
                    process::exit(1);
                }
            }
        }
        #[cfg(not(feature = "database"))]
        {
            eprintln!("Database support not compiled. Rebuild with --features database");
            eprintln!("  cargo build --release --bin train --features database");
            process::exit(1);
        }
    } else if let Some(ref path) = data_path {
        println!("Loading draws from {:?}...", path);
        match load_draws_from_file(path) {
            Ok(d) => d,
            Err(e) => {
                eprintln!("Error loading data: {}", e);
                process::exit(1);
            }
        }
    } else {
        eprintln!("No data source specified. Use --data or --db");
        process::exit(1);
    };

    println!("Loaded {} draws", draws.len());

    if draws.len() < 100 {
        eprintln!("Warning: Very few draws loaded. Model may not train well.");
    }

    // Create training samples
    println!("Creating training samples...");
    let samples = create_training_samples(&draws);
    println!("Created {} training samples", samples.len());

    // Initialize device (GPU or CPU)
    let device = if use_gpu {
        match Device::new_cuda(0) {
            Ok(d) => {
                println!("Using device: CUDA GPU (device 0)");
                d
            }
            Err(e) => {
                eprintln!("Failed to initialize CUDA: {}. Falling back to CPU.", e);
                println!("Using device: CPU");
                Device::Cpu
            }
        }
    } else {
        println!("Using device: CPU (use --gpu for CUDA acceleration)");
        Device::Cpu
    };
    println!();

    // Train model
    let model = match train(&samples, epochs, learning_rate, batch_size, &device) {
        Ok(m) => m,
        Err(e) => {
            eprintln!("Training failed: {}", e);
            process::exit(1);
        }
    };

    // Save model
    println!();
    println!("Saving model to {:?}...", output_path);
    match model.save(&output_path) {
        Ok(_) => println!("Model saved successfully!"),
        Err(e) => {
            eprintln!("Failed to save model: {}", e);
            process::exit(1);
        }
    }

    println!();
    println!("=== Training Complete ===");
    println!("To use the model, copy {:?} to the ml-service directory", output_path);
}

/// Mask password in database URL for display
fn mask_password(url: &str) -> String {
    if let Some(at_pos) = url.find('@') {
        if let Some(colon_pos) = url[..at_pos].rfind(':') {
            let prefix = &url[..colon_pos + 1];
            let suffix = &url[at_pos..];
            return format!("{}****{}", prefix, suffix);
        }
    }
    url.to_string()
}

fn print_usage() {
    println!("OracleBrain Training Tool");
    println!();
    println!("Usage: train [OPTIONS]");
    println!();
    println!("Data Source (one required):");
    println!("  -d, --data <FILE>     Path to ml.txt data file");
    println!("  --db <URL>            MySQL database URL (requires --features database)");
    println!("                        Format: mysql://user:pass@host:port/database");
    println!();
    println!("Options:");
    println!("  -o, --output <FILE>   Output model file (default: model.safetensors)");
    println!("  -e, --epochs <N>      Number of training epochs (default: {})", EPOCHS);
    println!("  --lr <RATE>           Learning rate (default: {})", LEARNING_RATE);
    println!("  -b, --batch <N>       Batch size (default: {})", BATCH_SIZE);
    println!("  -g, --gpu             Use CUDA GPU for training (requires --features cuda)");
    println!("  -h, --help            Show this help message");
    println!();
    println!("Examples:");
    println!("  # Train from file (CPU)");
    println!("  train --data ml.txt --epochs 100");
    println!();
    println!("  # Train from database");
    println!("  train --db \"mysql://lottery:secret@db:3306/lottery\" --epochs 100");
    println!();
    println!("  # GPU training from database");
    println!("  train --gpu --db \"mysql://lottery:secret@db:3306/lottery\"");
}
