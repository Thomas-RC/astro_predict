use axum::{
    extract::{Json, State},
    http::StatusCode,
    response::IntoResponse,
    routing::{get, post},
    Router,
};
use candle_core::Device;
use chrono::{Datelike, NaiveDate};
use serde::{Deserialize, Serialize};
use std::net::SocketAddr;
use std::sync::Arc;
use tower_http::cors::{Any, CorsLayer};
use tower_http::trace::TraceLayer;
use tracing_subscriber::{layer::SubscriberExt, util::SubscriberInitExt};

mod model;

use model::OracleBrain;

/// Application state containing the loaded model
struct AppState {
    model: OracleBrain,
}

#[derive(Debug, Deserialize)]
struct PredictRequest {
    /// Previous draw numbers (5 numbers from 1-80)
    prev_draw: Vec<u8>,
    /// Day of week (1-7, Monday=1)
    day_of_week: u8,
    /// Week of year (1-53)
    week_of_year: u8,
    /// Time slot: "afternoon" or "evening"
    time_slot: String,
}

#[derive(Debug, Serialize)]
struct PredictResponse {
    /// Probability scores for numbers 1-80
    scores: Vec<f32>,
    /// Top 20 recommended numbers
    top_20: Vec<u8>,
    /// Model inference time in milliseconds
    inference_time_ms: f64,
}

/// Smart prediction request - auto-calculates features from recent draws
#[derive(Debug, Deserialize)]
struct SmartPredictRequest {
    /// Recent draw history
    recent_draws: Vec<DrawInput>,
    /// Target date for prediction (YYYY-MM-DD)
    target_date: String,
    /// Time slot: "afternoon" or "evening"
    target_slot: String,
}

#[derive(Debug, Deserialize)]
struct DrawInput {
    date: String,
    slot: String,
    numbers: Vec<u8>,
}

#[derive(Debug, Serialize)]
struct HealthResponse {
    status: &'static str,
    version: &'static str,
}

/// Default model file path
const MODEL_PATH: &str = "model.safetensors";

#[tokio::main]
async fn main() {
    // Initialize tracing
    tracing_subscriber::registry()
        .with(
            tracing_subscriber::EnvFilter::try_from_default_env()
                .unwrap_or_else(|_| "ml_service=info,tower_http=info".into()),
        )
        .with(tracing_subscriber::fmt::layer())
        .init();

    // Load model from file or use random weights
    let model_path = std::env::var("MODEL_PATH").unwrap_or_else(|_| MODEL_PATH.to_string());
    let device = Device::Cpu;

    let model = OracleBrain::load_or_new(&model_path, &device)
        .expect("Failed to initialize model");

    let state = Arc::new(AppState { model });

    // Build router
    let app = Router::new()
        .route("/health", get(health_check))
        .route("/predict", post(predict))
        .route("/predict/smart", post(predict_smart))
        .layer(TraceLayer::new_for_http())
        .layer(
            CorsLayer::new()
                .allow_origin(Any)
                .allow_methods(Any)
                .allow_headers(Any),
        )
        .with_state(state);

    // Get host and port from environment
    let host = std::env::var("HOST").unwrap_or_else(|_| "0.0.0.0".to_string());
    let port: u16 = std::env::var("PORT")
        .unwrap_or_else(|_| "3000".to_string())
        .parse()
        .expect("PORT must be a number");

    let addr: SocketAddr = format!("{}:{}", host, port)
        .parse()
        .expect("Invalid address");

    tracing::info!("ML Service starting on {}", addr);

    let listener = tokio::net::TcpListener::bind(addr).await.unwrap();
    axum::serve(listener, app).await.unwrap();
}

async fn health_check() -> impl IntoResponse {
    Json(HealthResponse {
        status: "ok",
        version: env!("CARGO_PKG_VERSION"),
    })
}

async fn predict(
    State(state): State<Arc<AppState>>,
    Json(payload): Json<PredictRequest>,
) -> Result<impl IntoResponse, AppError> {
    let start = std::time::Instant::now();

    // Validate input
    if payload.prev_draw.len() != 5 {
        return Err(AppError::Validation("prev_draw must contain exactly 5 numbers".into()));
    }

    if payload.prev_draw.iter().any(|&n| n < 1 || n > 80) {
        return Err(AppError::Validation("Numbers must be between 1 and 80".into()));
    }

    // Generate predictions using the pre-loaded model
    let scores = model::predict_with_model(
        &state.model,
        &payload.prev_draw,
        payload.day_of_week,
        payload.week_of_year,
        &payload.time_slot,
    )?;

    // Get top 20 numbers (1-indexed)
    let mut indexed_scores: Vec<(usize, f32)> = scores.iter().enumerate().collect::<Vec<_>>()
        .into_iter()
        .map(|(i, &s)| (i, s))
        .collect();
    indexed_scores.sort_by(|a, b| b.1.partial_cmp(&a.1).unwrap());
    let top_20: Vec<u8> = indexed_scores.iter().take(20).map(|(i, _)| (*i + 1) as u8).collect();

    let inference_time_ms = start.elapsed().as_secs_f64() * 1000.0;

    tracing::info!(
        inference_time_ms = inference_time_ms,
        top_5 = ?&top_20[..5],
        "Prediction completed"
    );

    Ok(Json(PredictResponse {
        scores,
        top_20,
        inference_time_ms,
    }))
}

/// Smart prediction endpoint - auto-calculates features from recent draws
async fn predict_smart(
    State(state): State<Arc<AppState>>,
    Json(payload): Json<SmartPredictRequest>,
) -> Result<impl IntoResponse, AppError> {
    let start = std::time::Instant::now();

    // Parse target date
    let target_date = NaiveDate::parse_from_str(&payload.target_date, "%Y-%m-%d")
        .map_err(|e| AppError::Validation(format!("Invalid target_date format: {}", e)))?;

    // Calculate day_of_week and week_of_year from target date
    let day_of_week = target_date.weekday().num_days_from_monday() as u8 + 1;
    let week_of_year = target_date.iso_week().week() as u8;

    // Get prev_draw from the most recent draw
    let prev_draw: Vec<u8> = if let Some(last_draw) = payload.recent_draws.first() {
        // Take first 5 numbers from the most recent draw
        last_draw.numbers.iter().take(5).copied().collect()
    } else {
        return Err(AppError::Validation("recent_draws cannot be empty".into()));
    };

    if prev_draw.len() < 5 {
        return Err(AppError::Validation("Most recent draw must have at least 5 numbers".into()));
    }

    // Validate numbers
    if prev_draw.iter().any(|&n| n < 1 || n > 80) {
        return Err(AppError::Validation("Numbers must be between 1 and 80".into()));
    }

    // Generate predictions
    let scores = model::predict_with_model(
        &state.model,
        &prev_draw,
        day_of_week,
        week_of_year,
        &payload.target_slot,
    )?;

    // Get top 20 numbers
    let mut indexed_scores: Vec<(usize, f32)> = scores.iter().enumerate()
        .map(|(i, &s)| (i, s))
        .collect();
    indexed_scores.sort_by(|a, b| b.1.partial_cmp(&a.1).unwrap());
    let top_20: Vec<u8> = indexed_scores.iter().take(20).map(|(i, _)| (*i + 1) as u8).collect();

    let inference_time_ms = start.elapsed().as_secs_f64() * 1000.0;

    tracing::info!(
        inference_time_ms = inference_time_ms,
        top_5 = ?&top_20[..5],
        target_date = %payload.target_date,
        target_slot = %payload.target_slot,
        "Smart prediction completed"
    );

    Ok(Json(PredictResponse {
        scores,
        top_20,
        inference_time_ms,
    }))
}

// Error handling
#[derive(Debug)]
enum AppError {
    Validation(String),
    Model(String),
}

impl IntoResponse for AppError {
    fn into_response(self) -> axum::response::Response {
        let (status, message) = match self {
            AppError::Validation(msg) => (StatusCode::BAD_REQUEST, msg),
            AppError::Model(msg) => (StatusCode::INTERNAL_SERVER_ERROR, msg),
        };

        let body = serde_json::json!({
            "error": message
        });

        (status, Json(body)).into_response()
    }
}
