//! ML Service library for OracleBrain model
//!
//! This library provides:
//! - Model inference for lottery number prediction
//! - Training utilities for the MLP model

pub mod train;

/// Error type for model operations (used by library consumers)
#[derive(Debug)]
pub enum AppError {
    Validation(String),
    Model(String),
}

impl std::fmt::Display for AppError {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        match self {
            AppError::Validation(msg) => write!(f, "Validation error: {}", msg),
            AppError::Model(msg) => write!(f, "Model error: {}", msg),
        }
    }
}

impl std::error::Error for AppError {}
