# Plan Implementacji Potoku Treningowego (Training Pipeline)
## Asystent Gier Liczbowych - OracleBrain Model

---

## 1. Przegląd Pipeline'u Treningowego

Pipeline treningowy to aplikacja CLI napisana w czystym Rust, która realizuje pełny cykl szkolenia modelu MLP (Multi-Layer Perceptron) do przewidywania prawdopodobieństwa wylosowania liczb w grze Multi Multi.

### Diagram przepływu danych

```
┌─────────────────┐     ┌─────────────────┐     ┌─────────────────┐
│   MySQL/MariaDB │────▶│  Data Ingestion │────▶│ Feature Engine  │
│  (tabela draws) │     │     (sqlx)      │     │ (One-Hot + Meta)│
└─────────────────┘     └─────────────────┘     └─────────────────┘
                                                        │
                                                        ▼
┌─────────────────┐     ┌─────────────────┐     ┌─────────────────┐
│  .safetensors   │◀────│   Serializacja  │◀────│  Training Loop  │
│   (model.st)    │     │    (VarMap)     │     │  (Candle + SGD) │
└─────────────────┘     └─────────────────┘     └─────────────────┘
        │
        ▼
┌─────────────────┐
│ Inference Svc   │
│ (Axum HTTP API) │
└─────────────────┘
```

### Kluczowe etapy procesu treningowego

| # | Etap | Opis |
|---|------|------|
| 1 | **Data Ingestion** | Pobieranie danych historycznych z MySQL przez sqlx |
| 2 | **Preprocessing** | Parsowanie JSON, filtrowanie, sortowanie chronologiczne |
| 3 | **Feature Engineering** | Konwersja na One-Hot Encoding + metadane czasowe |
| 4 | **Sliding Window** | Tworzenie par (X, Y) z kolejnych losowań |
| 5 | **Batching** | Podział datasetu na mini-batche |
| 6 | **Training Loop** | Pętla epok z forward/backward pass |
| 7 | **Validation** | Ewaluacja na zbiorze walidacyjnym |
| 8 | **Serialization** | Zapis wag do formatu .safetensors |

---

## 2. Zależności (Cargo.toml)

```toml
[package]
name = "ml-service"
version = "0.1.0"
edition = "2021"
description = "Oracle Brain - ML Training Pipeline & Inference Service"

[dependencies]
# === ML Framework ===
candle-core = "0.8"
candle-nn = "0.8"
safetensors = "0.4"

# === Database ===
sqlx = { version = "0.8", features = ["runtime-tokio", "mysql", "chrono", "json"] }

# === Async Runtime ===
tokio = { version = "1", features = ["full"] }

# === Serialization ===
serde = { version = "1", features = ["derive"] }
serde_json = "1"

# === Date/Time ===
chrono = { version = "0.4", features = ["serde"] }

# === Randomization ===
rand = "0.8"

# === Progress Bar ===
indicatif = "0.17"

# === CLI Arguments ===
clap = { version = "4", features = ["derive"] }

# === Logging ===
tracing = "0.1"
tracing-subscriber = { version = "0.3", features = ["env-filter"] }

# === Error Handling ===
anyhow = "1"
thiserror = "1"

# === Optional: Web framework (for inference service) ===
axum = { version = "0.7", optional = true }
tower-http = { version = "0.5", features = ["cors", "trace"], optional = true }

[features]
default = []
cuda = ["candle-core/cuda", "candle-nn/cuda"]
server = ["axum", "tower-http"]

[[bin]]
name = "train"
path = "src/bin/train.rs"

[[bin]]
name = "ml-service"
path = "src/main.rs"
required-features = ["server"]

[profile.release]
opt-level = 3
lto = true
codegen-units = 1
strip = true
```

### Wyjaśnienie zależności

| Crate | Rola | Wyzwanie w Rust |
|-------|------|-----------------|
| `candle-core` | Operacje tensorowe (odpowiednik numpy) | Brak automatycznego broadcastingu - wymaga jawnych reshapów |
| `candle-nn` | Warstwy NN, optymalizatory, VarMap | API różni się od PyTorch - trzeba ręcznie zarządzać VarMap |
| `sqlx` | Async dostęp do MySQL | Compile-time query checking wymaga działającej bazy lub sqlx-offline |
| `chrono` | Parsowanie dat | Konwersja time_slot ENUM na struktury Rust |
| `indicatif` | Progress bar | Brak w standardowej bibliotece |
| `clap` | Parsowanie argumentów CLI | Derive macro wymaga odpowiednich atrybutów |

---

## 3. Pobieranie i Przygotowanie Danych

### 3.1 Struktura danych z bazy

```rust
use chrono::NaiveDate;
use serde::Deserialize;
use sqlx::FromRow;

/// Rekord losowania z bazy danych
#[derive(Debug, Clone, FromRow)]
pub struct DrawRow {
    pub id: i64,
    pub draw_date: NaiveDate,
    pub time_slot: TimeSlot,
    pub numbers: sqlx::types::Json<Vec<u8>>,
}

/// Enum dla time_slot (mapowany z MySQL ENUM)
#[derive(Debug, Clone, Copy, PartialEq, Eq, sqlx::Type, Deserialize)]
#[sqlx(type_name = "VARCHAR")]
#[sqlx(rename_all = "lowercase")]
pub enum TimeSlot {
    Afternoon,
    Evening,
}

impl TimeSlot {
    pub fn as_str(&self) -> &'static str {
        match self {
            TimeSlot::Afternoon => "afternoon",
            TimeSlot::Evening => "evening",
        }
    }
}
```

### 3.2 Moduł Data Ingestion

```rust
use sqlx::mysql::MySqlPoolOptions;
use sqlx::MySqlPool;

/// Konfiguracja połączenia z bazą
pub struct DbConfig {
    pub host: String,
    pub port: u16,
    pub database: String,
    pub username: String,
    pub password: String,
}

impl DbConfig {
    /// Tworzy connection string z konfiguracji
    pub fn connection_string(&self) -> String {
        format!(
            "mysql://{}:{}@{}:{}/{}",
            self.username, self.password, self.host, self.port, self.database
        )
    }

    /// Ładuje konfigurację ze zmiennych środowiskowych
    pub fn from_env() -> Result<Self, std::env::VarError> {
        Ok(Self {
            host: std::env::var("DB_HOST").unwrap_or_else(|_| "localhost".to_string()),
            port: std::env::var("DB_PORT")
                .unwrap_or_else(|_| "3306".to_string())
                .parse()
                .unwrap_or(3306),
            database: std::env::var("DB_DATABASE")?,
            username: std::env::var("DB_USERNAME")?,
            password: std::env::var("DB_PASSWORD")?,
        })
    }
}

/// Manager danych treningowych
pub struct DataLoader {
    pool: MySqlPool,
}

impl DataLoader {
    /// Tworzy nowy DataLoader z konfiguracją
    pub async fn new(config: &DbConfig) -> Result<Self, sqlx::Error> {
        let pool = MySqlPoolOptions::new()
            .max_connections(5)
            .connect(&config.connection_string())
            .await?;

        Ok(Self { pool })
    }

    /// Pobiera wszystkie losowania posortowane chronologicznie
    pub async fn fetch_all_draws(&self) -> Result<Vec<DrawRow>, sqlx::Error> {
        let draws = sqlx::query_as::<_, DrawRow>(
            r#"
            SELECT id, draw_date, time_slot, numbers
            FROM draws
            ORDER BY draw_date ASC,
                     CASE time_slot
                         WHEN 'afternoon' THEN 0
                         WHEN 'evening' THEN 1
                     END ASC
            "#
        )
        .fetch_all(&self.pool)
        .await?;

        Ok(draws)
    }

    /// Pobiera losowania z określonego zakresu dat
    pub async fn fetch_draws_in_range(
        &self,
        from: NaiveDate,
        to: NaiveDate,
    ) -> Result<Vec<DrawRow>, sqlx::Error> {
        let draws = sqlx::query_as::<_, DrawRow>(
            r#"
            SELECT id, draw_date, time_slot, numbers
            FROM draws
            WHERE draw_date BETWEEN ? AND ?
            ORDER BY draw_date ASC,
                     CASE time_slot
                         WHEN 'afternoon' THEN 0
                         WHEN 'evening' THEN 1
                     END ASC
            "#
        )
        .bind(from)
        .bind(to)
        .fetch_all(&self.pool)
        .await?;

        Ok(draws)
    }

    /// Pobiera N ostatnich losowań (dla inferencji)
    pub async fn fetch_latest_draws(&self, n: usize) -> Result<Vec<DrawRow>, sqlx::Error> {
        let draws = sqlx::query_as::<_, DrawRow>(
            r#"
            SELECT id, draw_date, time_slot, numbers
            FROM draws
            ORDER BY draw_date DESC,
                     CASE time_slot
                         WHEN 'evening' THEN 0
                         WHEN 'afternoon' THEN 1
                     END DESC
            LIMIT ?
            "#
        )
        .bind(n as i64)
        .fetch_all(&self.pool)
        .await?;

        // Odwróć kolejność - chcemy chronologicznie
        let mut draws = draws;
        draws.reverse();
        Ok(draws)
    }
}
```

### 3.3 Wyzwania specyficzne dla Rust

| Wyzwanie | Rozwiązanie |
|----------|-------------|
| **Brak pandas DataFrame** | Używamy `Vec<DrawRow>` + iteratory |
| **JSON w kolumnie** | `sqlx::types::Json<Vec<u8>>` automatycznie deserializuje |
| **ENUM w MySQL** | Własny typ z `#[derive(sqlx::Type)]` |
| **Async I/O** | Cały pipeline async z `tokio` runtime |
| **Connection pooling** | `MySqlPoolOptions` z limitem połączeń |

---

## 4. Feature Engineering w Rust

### 4.1 Stałe modelu

```rust
/// Rozmiar wektora wejściowego
/// - 80: One-hot encoding dla liczb 1-80 (poprzednie losowanie)
/// - 7: One-hot encoding dnia tygodnia (1=Poniedziałek ... 7=Niedziela)
/// - 2: One-hot encoding slotu czasowego (afternoon/evening)
/// - 1: Znormalizowany numer tygodnia w roku (0.0-1.0)
pub const INPUT_SIZE: usize = 90;

/// Rozmiar wyjścia - prawdopodobieństwo dla każdej liczby 1-80
pub const OUTPUT_SIZE: usize = 80;

/// Rozmiar warstwy ukrytej
pub const HIDDEN_SIZE: usize = 128;
```

### 4.2 One-Hot Encoding

```rust
use chrono::{Datelike, NaiveDate};

/// Enkoduje wektor cech z danych losowania
pub fn encode_features(
    prev_numbers: &[u8],      // 5 liczb z poprzedniego losowania
    date: NaiveDate,          // Data bieżącego losowania
    time_slot: TimeSlot,      // Slot czasowy
) -> Vec<f32> {
    let mut features = vec![0.0f32; INPUT_SIZE];

    // === Indeksy 0-79: One-hot encoding poprzednich liczb ===
    // Dla każdej z 5 wylosowanych liczb ustawiamy 1.0 na odpowiedniej pozycji
    for &num in prev_numbers.iter().take(5) {
        if num >= 1 && num <= 80 {
            features[(num - 1) as usize] = 1.0;
        }
    }

    // === Indeksy 80-86: One-hot encoding dnia tygodnia ===
    // chrono: Monday = 0, Tuesday = 1, ..., Sunday = 6
    // My używamy: Monday = 1, ..., Sunday = 7
    let day_of_week = date.weekday().num_days_from_monday() as usize; // 0-6
    features[80 + day_of_week] = 1.0;

    // === Indeksy 87-88: One-hot encoding slotu czasowego ===
    match time_slot {
        TimeSlot::Afternoon => features[87] = 1.0,
        TimeSlot::Evening => features[88] = 1.0,
    }

    // === Indeks 89: Znormalizowany numer tygodnia (1-53 -> 0.0-1.0) ===
    let week_of_year = date.iso_week().week() as f32;
    features[89] = week_of_year / 53.0;

    features
}

/// Enkoduje target (etykiety) jako rozkład prawdopodobieństwa
/// Dla Multi Multi losuje się 20 liczb - wszystkie dostają równą wagę
pub fn encode_target(numbers: &[u8]) -> Vec<f32> {
    let mut target = vec![0.0f32; OUTPUT_SIZE];

    // Ustawiamy 1.0 dla każdej wylosowanej liczby
    for &num in numbers.iter() {
        if num >= 1 && num <= 80 {
            target[(num - 1) as usize] = 1.0;
        }
    }

    // Normalizacja do rozkładu prawdopodobieństwa (suma = 1.0)
    let sum: f32 = target.iter().sum();
    if sum > 0.0 {
        for t in &mut target {
            *t /= sum;
        }
    }

    target
}
```

### 4.3 Sliding Window - Tworzenie Dataset'u

```rust
/// Pojedynczy przykład treningowy
#[derive(Debug, Clone)]
pub struct TrainingSample {
    /// Wektor wejściowy (90 cech)
    pub features: Vec<f32>,
    /// Wektor docelowy (80 prawdopodobieństw)
    pub target: Vec<f32>,
}

/// Konwertuje surowe rekordy na próbki treningowe
/// Implementacja Sliding Window: używamy losowania N jako input do predykcji losowania N+1
pub fn create_training_samples(draws: &[DrawRow]) -> Vec<TrainingSample> {
    let mut samples = Vec::with_capacity(draws.len().saturating_sub(1));

    // Iterujemy od drugiego losowania (index 1)
    // Każde losowanie używa poprzedniego jako input
    for window in draws.windows(2) {
        let prev_draw = &window[0];
        let curr_draw = &window[1];

        // Ekstrakcja liczb z JSON
        let prev_numbers: Vec<u8> = prev_draw.numbers.0.clone();
        let curr_numbers: Vec<u8> = curr_draw.numbers.0.clone();

        // Feature engineering
        let features = encode_features(
            &prev_numbers,
            curr_draw.draw_date,
            curr_draw.time_slot,
        );

        let target = encode_target(&curr_numbers);

        samples.push(TrainingSample { features, target });
    }

    samples
}

/// Podział na zbiór treningowy i walidacyjny
pub fn train_test_split(
    samples: Vec<TrainingSample>,
    test_ratio: f32,
) -> (Vec<TrainingSample>, Vec<TrainingSample>) {
    let split_idx = ((1.0 - test_ratio) * samples.len() as f32) as usize;
    let (train, test) = samples.split_at(split_idx);
    (train.to_vec(), test.to_vec())
}
```

### 4.4 Wizualizacja One-Hot Encoding

```
Przykład: Poprzednie losowanie [3, 15, 42, 67, 80], Data: 2024-01-15 (Poniedziałek), Slot: Evening

Indeksy:  0    1    2    3   ... 14   ... 41   ... 66   ... 79   80   81  ... 86   87   88   89
Wartości: 0.0  0.0  1.0  0.0     1.0      1.0      1.0      1.0  1.0  0.0     0.0  0.0  1.0  0.06
          ╰─────────── Liczby 1-80 ───────────────────────────────╯  ╰── Dzień ──╯  ╰Slot╯ ╰Week╯
                    (3=1, 15=1, 42=1, 67=1, 80=1)                    (Pon=80)    (Eve=88) (3/53)
```

---

## 5. Definicja Modelu MLP

### 5.1 Architektura sieci

```
Input Layer (90) ──▶ Hidden Layer (128) ──▶ ReLU ──▶ Output Layer (80) ──▶ Softmax
     │                      │                              │
     │                      │                              │
  [batch, 90]          [batch, 128]                   [batch, 80]
                                                          │
                                                          ▼
                                               Probability Distribution
                                               (sum = 1.0 per sample)
```

### 5.2 Struktura modelu w Candle

```rust
use candle_core::{DType, Device, Tensor};
use candle_nn::{linear, ops, Linear, Module, VarBuilder, VarMap};

/// Trenowalny model MLP
///
/// Kluczowe elementy:
/// - `VarMap`: Kontener na wszystkie zmienne (wagi + bias) - pozwala na serializację
/// - `Linear`: Warstwa fully-connected (weight matrix + bias vector)
pub struct TrainableModel {
    /// Mapa zmiennych - kluczowa dla zapisu/odczytu wag
    pub varmap: VarMap,
    /// Pierwsza warstwa: Input(90) -> Hidden(128)
    layer1: Linear,
    /// Druga warstwa: Hidden(128) -> Output(80)
    layer2: Linear,
}

impl TrainableModel {
    /// Tworzy nowy model z losowymi wagami
    pub fn new(device: &Device) -> Result<Self, candle_core::Error> {
        // VarMap przechowuje wszystkie zmienne modelu
        let varmap = VarMap::new();

        // VarBuilder pozwala tworzyć warstwy z prefiksem nazwy
        // Dzięki temu wagi mają nazwy jak "layer1.weight", "layer1.bias"
        let vb = VarBuilder::from_varmap(&varmap, DType::F32, device);

        // Tworzenie warstw z automatyczną inicjalizacją wag (Xavier/Glorot)
        let layer1 = linear(INPUT_SIZE, HIDDEN_SIZE, vb.pp("layer1"))?;
        let layer2 = linear(HIDDEN_SIZE, OUTPUT_SIZE, vb.pp("layer2"))?;

        Ok(Self { varmap, layer1, layer2 })
    }

    /// Forward pass - propagacja w przód
    pub fn forward(&self, x: &Tensor) -> Result<Tensor, candle_core::Error> {
        // Pierwsza warstwa + ReLU
        let x = self.layer1.forward(x)?;
        let x = x.relu()?;

        // Druga warstwa + Softmax
        let x = self.layer2.forward(&x)?;

        // Softmax po wymiarze 1 (każdy sample osobno)
        // Gwarantuje że suma prawdopodobieństw = 1.0
        ops::softmax(&x, 1)
    }

    /// Zapisuje wagi do pliku .safetensors
    pub fn save<P: AsRef<std::path::Path>>(&self, path: P) -> Result<(), String> {
        self.varmap
            .save(&path)
            .map_err(|e| format!("Failed to save model: {}", e))
    }

    /// Ładuje wagi z pliku .safetensors
    pub fn load<P: AsRef<std::path::Path>>(
        path: P,
        device: &Device,
    ) -> Result<Self, candle_core::Error> {
        let varmap = VarMap::new();
        varmap.load(&path)?;

        let vb = VarBuilder::from_varmap(&varmap, DType::F32, device);
        let layer1 = linear(INPUT_SIZE, HIDDEN_SIZE, vb.pp("layer1"))?;
        let layer2 = linear(HIDDEN_SIZE, OUTPUT_SIZE, vb.pp("layer2"))?;

        Ok(Self { varmap, layer1, layer2 })
    }
}

/// Implementacja trait Module dla kompatybilności z Candle
impl Module for TrainableModel {
    fn forward(&self, x: &Tensor) -> Result<Tensor, candle_core::Error> {
        self.forward(x)
    }
}
```

### 5.3 Wyzwania z Candle

| Wyzwanie | Rozwiązanie |
|----------|-------------|
| **VarMap ownership** | VarMap musi żyć dłużej niż warstwy - przechowujemy w strukturze |
| **Brak automatycznego gradient tracking** | Candle trackuje gradienty automatycznie dla Var, nie dla Tensor |
| **Różnice API vs PyTorch** | `linear()` zamiast `nn.Linear()`, `ops::softmax()` zamiast `F.softmax()` |
| **Device management** | Trzeba jawnie przekazywać Device do każdej operacji |

---

## 6. Proces Treningu

### 6.1 Hiperparametry

```rust
/// Domyślne hiperparametry treningu
pub struct TrainingConfig {
    /// Liczba epok (przejść przez cały dataset)
    pub epochs: usize,
    /// Rozmiar mini-batcha
    pub batch_size: usize,
    /// Learning rate dla optymalizatora
    pub learning_rate: f64,
    /// Proporcja danych walidacyjnych (0.0-1.0)
    pub validation_split: f32,
    /// Czy używać early stopping
    pub early_stopping: bool,
    /// Patience dla early stopping (ile epok bez poprawy)
    pub patience: usize,
}

impl Default for TrainingConfig {
    fn default() -> Self {
        Self {
            epochs: 100,
            batch_size: 32,
            learning_rate: 0.001,  // Adam domyślnie dobrze działa z 0.001
            validation_split: 0.1,
            early_stopping: true,
            patience: 10,
        }
    }
}
```

### 6.2 Główna pętla treningowa

```rust
use candle_nn::{Optimizer, AdamW, ParamsAdamW};
use indicatif::{ProgressBar, ProgressStyle};
use rand::seq::SliceRandom;
use rand::thread_rng;

/// Wynik treningu
pub struct TrainingResult {
    pub model: TrainableModel,
    pub train_losses: Vec<f32>,
    pub val_losses: Vec<f32>,
    pub best_epoch: usize,
    pub best_val_loss: f32,
}

/// Główna funkcja treningowa
pub fn train(
    samples: &[TrainingSample],
    config: &TrainingConfig,
    device: &Device,
) -> Result<TrainingResult, String> {
    // === 1. Podział na train/validation ===
    let split_idx = ((1.0 - config.validation_split) * samples.len() as f32) as usize;
    let (train_samples, val_samples) = samples.split_at(split_idx);

    println!("Training samples: {}", train_samples.len());
    println!("Validation samples: {}", val_samples.len());

    // === 2. Inicjalizacja modelu ===
    let model = TrainableModel::new(device)
        .map_err(|e| format!("Failed to create model: {}", e))?;

    // === 3. Konfiguracja optymalizatora (AdamW) ===
    let adam_params = ParamsAdamW {
        lr: config.learning_rate,
        beta1: 0.9,
        beta2: 0.999,
        eps: 1e-8,
        weight_decay: 0.01,  // L2 regularization
    };

    let mut optimizer = AdamW::new(model.varmap.all_vars(), adam_params)
        .map_err(|e| format!("Failed to create optimizer: {}", e))?;

    // === 4. Przygotowanie do treningu ===
    let mut rng = thread_rng();
    let mut indices: Vec<usize> = (0..train_samples.len()).collect();

    let mut train_losses = Vec::with_capacity(config.epochs);
    let mut val_losses = Vec::with_capacity(config.epochs);
    let mut best_val_loss = f32::INFINITY;
    let mut best_epoch = 0;
    let mut patience_counter = 0;

    // Progress bar
    let progress = ProgressBar::new(config.epochs as u64);
    progress.set_style(
        ProgressStyle::default_bar()
            .template("[{elapsed_precise}] {bar:40.cyan/blue} {pos}/{len} | train_loss: {msg}")
            .unwrap(),
    );

    // === 5. Pętla epok ===
    for epoch in 0..config.epochs {
        // Shuffle indeksów na początku każdej epoki
        indices.shuffle(&mut rng);

        let mut epoch_loss = 0.0;
        let mut batch_count = 0;

        // === 6. Pętla mini-batchów ===
        for batch_start in (0..train_samples.len()).step_by(config.batch_size) {
            let batch_end = (batch_start + config.batch_size).min(train_samples.len());
            let batch_indices = &indices[batch_start..batch_end];
            let batch_len = batch_indices.len();

            // Zbieranie danych batcha
            let batch_features: Vec<f32> = batch_indices
                .iter()
                .flat_map(|&i| train_samples[i].features.clone())
                .collect();

            let batch_targets: Vec<f32> = batch_indices
                .iter()
                .flat_map(|&i| train_samples[i].target.clone())
                .collect();

            // Tworzenie tensorów
            let input = Tensor::from_vec(batch_features, (batch_len, INPUT_SIZE), device)
                .map_err(|e| format!("Input tensor error: {}", e))?;

            let target = Tensor::from_vec(batch_targets, (batch_len, OUTPUT_SIZE), device)
                .map_err(|e| format!("Target tensor error: {}", e))?;

            // === 7. Forward pass ===
            let output = model.forward(&input)
                .map_err(|e| format!("Forward pass error: {}", e))?;

            // === 8. Obliczanie straty (Cross-Entropy / KL Divergence) ===
            // loss = -sum(target * log(output))
            let loss = compute_cross_entropy_loss(&output, &target)?;

            let loss_val: f32 = loss.to_scalar()
                .map_err(|e| format!("Loss value error: {}", e))?;

            epoch_loss += loss_val;
            batch_count += 1;

            // === 9. Backward pass + aktualizacja wag ===
            optimizer.backward_step(&loss)
                .map_err(|e| format!("Backward step error: {}", e))?;
        }

        let avg_train_loss = epoch_loss / batch_count as f32;
        train_losses.push(avg_train_loss);

        // === 10. Walidacja ===
        let val_loss = evaluate(&model, val_samples, config.batch_size, device)?;
        val_losses.push(val_loss);

        progress.set_message(format!("{:.4} | val_loss: {:.4}", avg_train_loss, val_loss));
        progress.inc(1);

        // === 11. Early stopping ===
        if val_loss < best_val_loss {
            best_val_loss = val_loss;
            best_epoch = epoch;
            patience_counter = 0;
        } else {
            patience_counter += 1;
            if config.early_stopping && patience_counter >= config.patience {
                println!("\nEarly stopping at epoch {} (best: {})", epoch + 1, best_epoch + 1);
                break;
            }
        }

        // Logowanie co 10 epok
        if (epoch + 1) % 10 == 0 {
            println!(
                "\nEpoch {}/{}: train_loss={:.6}, val_loss={:.6}",
                epoch + 1, config.epochs, avg_train_loss, val_loss
            );
        }
    }

    progress.finish_with_message("Training complete!");

    Ok(TrainingResult {
        model,
        train_losses,
        val_losses,
        best_epoch,
        best_val_loss,
    })
}

/// Oblicza Cross-Entropy Loss dla multi-label classification
fn compute_cross_entropy_loss(output: &Tensor, target: &Tensor) -> Result<Tensor, String> {
    // Dodajemy małą wartość epsilon aby uniknąć log(0)
    let eps = 1e-7;
    let output_clamped = output.clamp(eps, 1.0 - eps)
        .map_err(|e| format!("Clamp error: {}", e))?;

    // Cross-entropy: -sum(target * log(output))
    let log_output = output_clamped.log()
        .map_err(|e| format!("Log error: {}", e))?;

    let loss = (target * &log_output)
        .map_err(|e| format!("Multiplication error: {}", e))?
        .neg()
        .map_err(|e| format!("Negation error: {}", e))?
        .sum_all()
        .map_err(|e| format!("Sum error: {}", e))?;

    Ok(loss)
}

/// Ewaluacja na zbiorze walidacyjnym (bez gradientów)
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

        let batch_features: Vec<f32> = batch_samples
            .iter()
            .flat_map(|s| s.features.clone())
            .collect();

        let batch_targets: Vec<f32> = batch_samples
            .iter()
            .flat_map(|s| s.target.clone())
            .collect();

        let input = Tensor::from_vec(batch_features, (batch_len, INPUT_SIZE), device)
            .map_err(|e| format!("Input tensor error: {}", e))?;

        let target = Tensor::from_vec(batch_targets, (batch_len, OUTPUT_SIZE), device)
            .map_err(|e| format!("Target tensor error: {}", e))?;

        let output = model.forward(&input)
            .map_err(|e| format!("Forward error: {}", e))?;

        let loss = compute_cross_entropy_loss(&output, &target)?;
        let loss_val: f32 = loss.to_scalar()
            .map_err(|e| format!("Loss value error: {}", e))?;

        total_loss += loss_val;
        batch_count += 1;
    }

    Ok(total_loss / batch_count as f32)
}
```

### 6.3 Alternatywne funkcje straty

```rust
/// Binary Cross-Entropy (dla multi-label)
/// Używana gdy każda liczba traktowana jako niezależna klasyfikacja binarna
fn binary_cross_entropy(output: &Tensor, target: &Tensor) -> Result<Tensor, String> {
    let eps = 1e-7;
    let output_clamped = output.clamp(eps, 1.0 - eps)
        .map_err(|e| format!("Clamp error: {}", e))?;

    // BCE: -[y*log(p) + (1-y)*log(1-p)]
    let one = Tensor::ones_like(&output_clamped)
        .map_err(|e| format!("Ones error: {}", e))?;

    let term1 = (target * output_clamped.log()
        .map_err(|e| format!("Log error: {}", e))?)
        .map_err(|e| format!("Mul error: {}", e))?;

    let term2 = ((&one - target)
        .map_err(|e| format!("Sub error: {}", e))?
        * (&one - &output_clamped)
            .map_err(|e| format!("Sub error: {}", e))?
            .log()
            .map_err(|e| format!("Log error: {}", e))?)
        .map_err(|e| format!("Mul error: {}", e))?;

    let loss = (term1 + term2)
        .map_err(|e| format!("Add error: {}", e))?
        .neg()
        .map_err(|e| format!("Neg error: {}", e))?
        .mean_all()
        .map_err(|e| format!("Mean error: {}", e))?;

    Ok(loss)
}

/// Mean Squared Error
/// Prostsza alternatywa dla regresji prawdopodobieństw
fn mse_loss(output: &Tensor, target: &Tensor) -> Result<Tensor, String> {
    let diff = (output - target)
        .map_err(|e| format!("Sub error: {}", e))?;

    let squared = (&diff * &diff)
        .map_err(|e| format!("Mul error: {}", e))?;

    squared.mean_all()
        .map_err(|e| format!("Mean error: {}", e))
}
```

---

## 7. Walidacja Modelu

### 7.1 Metryki ewaluacji

```rust
/// Metryki walidacji modelu
#[derive(Debug, Clone)]
pub struct ValidationMetrics {
    /// Średnia strata walidacyjna
    pub val_loss: f32,
    /// Top-k accuracy (czy prawdziwe liczby są w top-k predykcji)
    pub top_5_accuracy: f32,
    pub top_10_accuracy: f32,
    pub top_20_accuracy: f32,
    /// Mean Average Precision
    pub map_score: f32,
}

/// Oblicza metryki na zbiorze walidacyjnym
pub fn compute_validation_metrics(
    model: &TrainableModel,
    samples: &[TrainingSample],
    device: &Device,
) -> Result<ValidationMetrics, String> {
    let mut total_loss = 0.0;
    let mut top_5_hits = 0;
    let mut top_10_hits = 0;
    let mut top_20_hits = 0;
    let mut total_true_positives = 0;
    let mut ap_sum = 0.0;

    for sample in samples {
        // Forward pass
        let input = Tensor::from_vec(
            sample.features.clone(),
            (1, INPUT_SIZE),
            device,
        ).map_err(|e| format!("Input error: {}", e))?;

        let output = model.forward(&input)
            .map_err(|e| format!("Forward error: {}", e))?;

        let target = Tensor::from_vec(
            sample.target.clone(),
            (1, OUTPUT_SIZE),
            device,
        ).map_err(|e| format!("Target error: {}", e))?;

        // Loss
        let loss = compute_cross_entropy_loss(&output, &target)?;
        let loss_val: f32 = loss.to_scalar()
            .map_err(|e| format!("Loss error: {}", e))?;
        total_loss += loss_val;

        // Predykcje i prawdziwe wartości
        let predictions: Vec<f32> = output.squeeze(0)
            .map_err(|e| format!("Squeeze error: {}", e))?
            .to_vec1()
            .map_err(|e| format!("Vec error: {}", e))?;

        // Sortuj predykcje malejąco
        let mut indexed_preds: Vec<(usize, f32)> = predictions
            .iter()
            .enumerate()
            .map(|(i, &p)| (i, p))
            .collect();
        indexed_preds.sort_by(|a, b| b.1.partial_cmp(&a.1).unwrap());

        // Prawdziwe liczby (indeksy gdzie target > 0)
        let true_numbers: Vec<usize> = sample.target
            .iter()
            .enumerate()
            .filter(|(_, &t)| t > 0.0)
            .map(|(i, _)| i)
            .collect();

        // Top-k accuracy
        let top_5: Vec<usize> = indexed_preds.iter().take(5).map(|(i, _)| *i).collect();
        let top_10: Vec<usize> = indexed_preds.iter().take(10).map(|(i, _)| *i).collect();
        let top_20: Vec<usize> = indexed_preds.iter().take(20).map(|(i, _)| *i).collect();

        let hits_5 = true_numbers.iter().filter(|n| top_5.contains(n)).count();
        let hits_10 = true_numbers.iter().filter(|n| top_10.contains(n)).count();
        let hits_20 = true_numbers.iter().filter(|n| top_20.contains(n)).count();

        top_5_hits += hits_5;
        top_10_hits += hits_10;
        top_20_hits += hits_20;
        total_true_positives += true_numbers.len();

        // Average Precision dla tego sampla
        let ap = compute_average_precision(&indexed_preds, &true_numbers);
        ap_sum += ap;
    }

    let n = samples.len() as f32;
    let total_tp = total_true_positives as f32;

    Ok(ValidationMetrics {
        val_loss: total_loss / n,
        top_5_accuracy: top_5_hits as f32 / total_tp,
        top_10_accuracy: top_10_hits as f32 / total_tp,
        top_20_accuracy: top_20_hits as f32 / total_tp,
        map_score: ap_sum / n,
    })
}

/// Average Precision dla pojedynczego przykładu
fn compute_average_precision(
    ranked_preds: &[(usize, f32)],
    true_positives: &[usize],
) -> f32 {
    let mut hits = 0;
    let mut sum_precision = 0.0;

    for (rank, (idx, _)) in ranked_preds.iter().enumerate() {
        if true_positives.contains(idx) {
            hits += 1;
            let precision_at_k = hits as f32 / (rank + 1) as f32;
            sum_precision += precision_at_k;
        }
    }

    if true_positives.is_empty() {
        0.0
    } else {
        sum_precision / true_positives.len() as f32
    }
}
```

### 7.2 Raport walidacji

```rust
/// Generuje szczegółowy raport z walidacji
pub fn generate_validation_report(
    metrics: &ValidationMetrics,
    config: &TrainingConfig,
) -> String {
    format!(
        r#"
========================================
        MODEL VALIDATION REPORT
========================================

Training Configuration:
  - Epochs: {}
  - Batch Size: {}
  - Learning Rate: {}
  - Validation Split: {:.1}%

Validation Metrics:
  - Loss: {:.6}
  - Top-5 Accuracy: {:.2}%
  - Top-10 Accuracy: {:.2}%
  - Top-20 Accuracy: {:.2}%
  - Mean Average Precision: {:.4}

Interpretation:
  Top-20 Accuracy shows what percentage of
  truly drawn numbers appear in our top-20
  predictions. For Multi Multi (20 out of 80),
  random baseline would be ~25%.

========================================
"#,
        config.epochs,
        config.batch_size,
        config.learning_rate,
        config.validation_split * 100.0,
        metrics.val_loss,
        metrics.top_5_accuracy * 100.0,
        metrics.top_10_accuracy * 100.0,
        metrics.top_20_accuracy * 100.0,
        metrics.map_score,
    )
}
```

---

## 8. Zapis i Eksport Modelu

### 8.1 Format .safetensors

```rust
use safetensors::SafeTensors;
use std::collections::HashMap;
use std::fs;
use std::path::Path;

/// Zapisuje model do formatu safetensors
/// Format jest kompatybilny z serwisem inferencyjnym
pub fn save_model<P: AsRef<Path>>(
    model: &TrainableModel,
    path: P,
) -> Result<(), String> {
    // VarMap.save() automatycznie zapisuje w formacie safetensors
    model.varmap.save(&path)
        .map_err(|e| format!("Failed to save model: {}", e))?;

    // Weryfikacja zapisu
    let metadata = fs::metadata(&path)
        .map_err(|e| format!("Failed to read saved file: {}", e))?;

    println!("Model saved successfully:");
    println!("  Path: {:?}", path.as_ref());
    println!("  Size: {} bytes", metadata.len());

    Ok(())
}

/// Weryfikuje że zapisany model można załadować
pub fn verify_saved_model<P: AsRef<Path>>(
    path: P,
    device: &Device,
) -> Result<(), String> {
    println!("Verifying saved model...");

    // Próba załadowania
    let loaded_model = TrainableModel::load(&path, device)
        .map_err(|e| format!("Failed to load model: {}", e))?;

    // Testowy forward pass
    let test_input = Tensor::zeros((1, INPUT_SIZE), DType::F32, device)
        .map_err(|e| format!("Failed to create test input: {}", e))?;

    let output = loaded_model.forward(&test_input)
        .map_err(|e| format!("Forward pass failed: {}", e))?;

    // Weryfikacja wymiarów wyjścia
    let output_shape = output.dims();
    if output_shape != [1, OUTPUT_SIZE] {
        return Err(format!(
            "Unexpected output shape: {:?}, expected [1, {}]",
            output_shape, OUTPUT_SIZE
        ));
    }

    // Weryfikacja że output to valid probability distribution
    let probs: Vec<f32> = output.squeeze(0)
        .map_err(|e| format!("Squeeze error: {}", e))?
        .to_vec1()
        .map_err(|e| format!("Vec error: {}", e))?;

    let sum: f32 = probs.iter().sum();
    if (sum - 1.0).abs() > 0.01 {
        return Err(format!(
            "Output doesn't sum to 1.0: sum = {}",
            sum
        ));
    }

    println!("Model verification passed!");
    println!("  Output shape: {:?}", output_shape);
    println!("  Probability sum: {:.6}", sum);

    Ok(())
}

/// Eksportuje metadata modelu jako JSON
pub fn export_model_metadata<P: AsRef<Path>>(
    path: P,
    config: &TrainingConfig,
    metrics: &ValidationMetrics,
) -> Result<(), String> {
    let metadata = serde_json::json!({
        "model_version": "1.0.0",
        "architecture": {
            "type": "MLP",
            "input_size": INPUT_SIZE,
            "hidden_size": HIDDEN_SIZE,
            "output_size": OUTPUT_SIZE,
            "activation": "ReLU",
            "output_activation": "Softmax"
        },
        "training": {
            "epochs": config.epochs,
            "batch_size": config.batch_size,
            "learning_rate": config.learning_rate,
            "optimizer": "AdamW"
        },
        "validation": {
            "loss": metrics.val_loss,
            "top_5_accuracy": metrics.top_5_accuracy,
            "top_10_accuracy": metrics.top_10_accuracy,
            "top_20_accuracy": metrics.top_20_accuracy,
            "map_score": metrics.map_score
        },
        "created_at": chrono::Utc::now().to_rfc3339()
    });

    let json_str = serde_json::to_string_pretty(&metadata)
        .map_err(|e| format!("JSON serialization error: {}", e))?;

    let metadata_path = path.as_ref().with_extension("json");
    fs::write(&metadata_path, json_str)
        .map_err(|e| format!("Failed to write metadata: {}", e))?;

    println!("Model metadata exported to: {:?}", metadata_path);

    Ok(())
}
```

### 8.2 Kompatybilność z serwisem inferencyjnym

Zapisany plik `model.safetensors` jest w pełni kompatybilny z istniejącym kodem w `ml-service/src/model.rs`:

```rust
// W serwisie inferencyjnym (istniejący kod)
impl OracleBrain {
    pub fn load<P: AsRef<Path>>(path: P, device: &Device) -> Result<Self, candle_core::Error> {
        let varmap = VarMap::new();
        varmap.load(path)?;  // <-- Ładuje plik .safetensors
        let vb = VarBuilder::from_varmap(&varmap, DType::F32, device);

        let layer1 = candle_nn::linear(INPUT_SIZE, HIDDEN_SIZE, vb.pp("layer1"))?;
        let layer2 = candle_nn::linear(HIDDEN_SIZE, OUTPUT_SIZE, vb.pp("layer2"))?;

        Ok(Self { layer1, layer2 })
    }
}
```

**Kluczowe wymagania kompatybilności:**

| Element | Wartość | Opis |
|---------|---------|------|
| Format | `.safetensors` | Standard HuggingFace |
| Nazwy wag | `layer1.weight`, `layer1.bias`, `layer2.weight`, `layer2.bias` | Zgodne z `vb.pp("layerN")` |
| Typy | `F32` | 32-bitowe floaty |
| INPUT_SIZE | 90 | Musi być identyczny |
| HIDDEN_SIZE | 128 | Musi być identyczny |
| OUTPUT_SIZE | 80 | Musi być identyczny |

---

## 9. Kompletna Binarka Treningowa

### 9.1 Struktura plików

```
ml-service/
├── Cargo.toml
├── src/
│   ├── lib.rs              # Eksportuje moduły biblioteki
│   ├── main.rs             # Serwis HTTP (Axum)
│   ├── model.rs            # Definicja modelu dla inferencji
│   ├── train.rs            # Moduł treningowy (rozszerzony)
│   └── bin/
│       └── train.rs        # CLI do trenowania
└── model.safetensors       # Wytrenowany model (generowany)
```

### 9.2 Binarka CLI (`src/bin/train.rs`)

```rust
//! Training CLI for OracleBrain Model
//!
//! Usage:
//!   cargo run --bin train -- --epochs 100 --lr 0.001 --output model.safetensors
//!   cargo run --bin train --features cuda -- --gpu --epochs 200

use clap::Parser;
use candle_core::Device;
use std::path::PathBuf;

use ml_service::train::{
    DataLoader, DbConfig, TrainingConfig, TrainableModel,
    create_training_samples, train, compute_validation_metrics,
    save_model, verify_saved_model, export_model_metadata,
    generate_validation_report,
};

/// OracleBrain Training Tool - trains MLP model for lottery prediction
#[derive(Parser, Debug)]
#[command(author, version, about)]
struct Args {
    /// Output path for trained model
    #[arg(short, long, default_value = "model.safetensors")]
    output: PathBuf,

    /// Number of training epochs
    #[arg(short, long, default_value_t = 100)]
    epochs: usize,

    /// Batch size for training
    #[arg(short, long, default_value_t = 32)]
    batch_size: usize,

    /// Learning rate
    #[arg(long, default_value_t = 0.001)]
    lr: f64,

    /// Validation split ratio (0.0-1.0)
    #[arg(long, default_value_t = 0.1)]
    val_split: f32,

    /// Enable early stopping
    #[arg(long, default_value_t = true)]
    early_stopping: bool,

    /// Patience for early stopping
    #[arg(long, default_value_t = 10)]
    patience: usize,

    /// Use CUDA GPU for training
    #[arg(short, long)]
    gpu: bool,

    /// Database host
    #[arg(long, env = "DB_HOST", default_value = "localhost")]
    db_host: String,

    /// Database port
    #[arg(long, env = "DB_PORT", default_value_t = 3306)]
    db_port: u16,

    /// Database name
    #[arg(long, env = "DB_DATABASE")]
    db_name: String,

    /// Database username
    #[arg(long, env = "DB_USERNAME")]
    db_user: String,

    /// Database password
    #[arg(long, env = "DB_PASSWORD")]
    db_pass: String,

    /// Minimum number of draws required
    #[arg(long, default_value_t = 100)]
    min_draws: usize,
}

#[tokio::main]
async fn main() -> Result<(), Box<dyn std::error::Error>> {
    // Initialize logging
    tracing_subscriber::fmt()
        .with_env_filter(
            tracing_subscriber::EnvFilter::try_from_default_env()
                .unwrap_or_else(|_| "info".into())
        )
        .init();

    // Parse CLI arguments
    let args = Args::parse();

    println!("╔══════════════════════════════════════════╗");
    println!("║     OracleBrain Training Pipeline        ║");
    println!("╚══════════════════════════════════════════╝");
    println!();

    // === 1. Setup Device ===
    let device = if args.gpu {
        match Device::new_cuda(0) {
            Ok(d) => {
                println!("✓ Using CUDA GPU (device 0)");
                d
            }
            Err(e) => {
                println!("⚠ CUDA init failed: {}. Falling back to CPU.", e);
                Device::Cpu
            }
        }
    } else {
        println!("✓ Using CPU (add --gpu for CUDA acceleration)");
        Device::Cpu
    };

    // === 2. Connect to Database ===
    println!();
    println!("Connecting to database...");

    let db_config = DbConfig {
        host: args.db_host,
        port: args.db_port,
        database: args.db_name,
        username: args.db_user,
        password: args.db_pass,
    };

    let loader = DataLoader::new(&db_config).await?;
    println!("✓ Database connected");

    // === 3. Fetch Training Data ===
    println!();
    println!("Fetching historical draws...");

    let draws = loader.fetch_all_draws().await?;
    println!("✓ Loaded {} draws", draws.len());

    if draws.len() < args.min_draws {
        return Err(format!(
            "Insufficient data: {} draws (minimum: {})",
            draws.len(),
            args.min_draws
        ).into());
    }

    // === 4. Create Training Samples ===
    println!();
    println!("Creating training samples (sliding window)...");

    let samples = create_training_samples(&draws);
    println!("✓ Created {} training samples", samples.len());

    // === 5. Configure Training ===
    let config = TrainingConfig {
        epochs: args.epochs,
        batch_size: args.batch_size,
        learning_rate: args.lr,
        validation_split: args.val_split,
        early_stopping: args.early_stopping,
        patience: args.patience,
    };

    println!();
    println!("Training Configuration:");
    println!("  Epochs: {}", config.epochs);
    println!("  Batch size: {}", config.batch_size);
    println!("  Learning rate: {}", config.learning_rate);
    println!("  Validation split: {:.1}%", config.validation_split * 100.0);
    println!("  Early stopping: {} (patience: {})",
             config.early_stopping, config.patience);

    // === 6. Train Model ===
    println!();
    println!("Starting training...");
    println!();

    let result = train(&samples, &config, &device)?;

    println!();
    println!("Training completed!");
    println!("  Best epoch: {} (val_loss: {:.6})",
             result.best_epoch + 1, result.best_val_loss);

    // === 7. Final Validation ===
    println!();
    println!("Computing final validation metrics...");

    let split_idx = ((1.0 - config.validation_split) * samples.len() as f32) as usize;
    let val_samples = &samples[split_idx..];

    let metrics = compute_validation_metrics(&result.model, val_samples, &device)?;

    let report = generate_validation_report(&metrics, &config);
    println!("{}", report);

    // === 8. Save Model ===
    println!("Saving model...");

    save_model(&result.model, &args.output)?;

    // === 9. Verify Saved Model ===
    println!();
    verify_saved_model(&args.output, &device)?;

    // === 10. Export Metadata ===
    println!();
    export_model_metadata(&args.output, &config, &metrics)?;

    println!();
    println!("╔══════════════════════════════════════════╗");
    println!("║         Training Complete!               ║");
    println!("╚══════════════════════════════════════════╝");
    println!();
    println!("Model saved to: {:?}", args.output);
    println!();
    println!("To use in inference service:");
    println!("  export MODEL_PATH={:?}", args.output);
    println!("  cargo run --bin ml-service --features server");

    Ok(())
}
```

---

## 10. Plan Wdrożenia Krok po Kroku

### Etap 1: Przygotowanie środowiska (1 dzień)

1. **Zaktualizuj Cargo.toml** z nowymi zależnościami:
   ```bash
   cd ml-service
   # Dodaj sqlx, chrono, clap do Cargo.toml
   cargo check
   ```

2. **Skonfiguruj SQLx offline mode** (opcjonalnie):
   ```bash
   cargo install sqlx-cli
   sqlx prepare --database-url "mysql://user:pass@host/db"
   ```

3. **Przygotuj zmienne środowiskowe**:
   ```bash
   # .env
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=lottery_assistant
   DB_USERNAME=app
   DB_PASSWORD=secret
   ```

### Etap 2: Implementacja Data Layer (2 dni)

1. **Utwórz `src/db.rs`** z `DataLoader` i `DbConfig`
2. **Dodaj testy jednostkowe** dla parsowania JSON z kolumny `numbers`
3. **Przetestuj połączenie** z bazą deweloperską

```bash
# Test połączenia
cargo test db_connection_test
```

### Etap 3: Feature Engineering (1 dzień)

1. **Przenieś istniejący kod** z `src/train.rs` do nowej struktury
2. **Dodaj wsparcie dla `chrono::NaiveDate`** zamiast stringów
3. **Napisz testy** dla `encode_features()` i `encode_target()`

```bash
cargo test feature_encoding
```

### Etap 4: Training Loop (2 dni)

1. **Zaimplementuj `train()`** z AdamW optymalizatorem
2. **Dodaj progress bar** i logowanie metryk
3. **Implementuj early stopping**
4. **Przetestuj na małym zbiorze** (~100 próbek)

```bash
# Test z minimalnym zbiorem
cargo run --bin train -- --epochs 10 --db-name test_db
```

### Etap 5: Walidacja (1 dzień)

1. **Zaimplementuj `compute_validation_metrics()`**
2. **Dodaj raportowanie** Top-k accuracy i MAP
3. **Stwórz benchmark** vs random baseline

### Etap 6: Serializacja i eksport (0.5 dnia)

1. **Przetestuj zapis/odczyt** .safetensors
2. **Sprawdź kompatybilność** z serwisem inferencyjnym
3. **Dodaj eksport metadanych** jako JSON

```bash
# Pełny test end-to-end
cargo run --bin train -- --output test_model.safetensors
cargo run --bin ml-service --features server
curl -X POST localhost:3000/predict -d '{"prev_draw":[1,2,3,4,5],...}'
```

### Etap 7: Integracja i dokumentacja (0.5 dnia)

1. **Zaktualizuj Dockerfile** dla binarki treningowej
2. **Dodaj target do Makefile**:
   ```makefile
   train:
       docker-compose exec ml cargo run --bin train --release -- \
           --epochs 200 --output /app/model.safetensors
   ```
3. **Napisz README** z instrukcją użycia

### Harmonogram podsumowanie

| Etap | Czas | Deliverable |
|------|------|-------------|
| Środowisko | 1 dzień | Działający `cargo check`, .env |
| Data Layer | 2 dni | `DataLoader` pobierający z MySQL |
| Features | 1 dzień | One-Hot encoding, sliding window |
| Training | 2 dni | Działająca pętla treningowa |
| Walidacja | 1 dzień | Metryki, raporty |
| Serializacja | 0.5 dnia | Kompatybilny .safetensors |
| Integracja | 0.5 dnia | Dokumentacja, Makefile |
| **Razem** | **8 dni** | Kompletny pipeline |

---

## 11. Dodatkowe uwagi

### 11.1 Optymalizacje wydajności

- **CUDA**: Użyj `--features cuda` dla GPU acceleration
- **Release build**: `cargo build --release` dla 10-20x speedup
- **Parallel data loading**: Możliwe z `rayon` dla preprocessingu

### 11.2 Potencjalne rozszerzenia

1. **Extended sliding window**: Użycie N poprzednich losowań zamiast 1
2. **Dropout**: Regularyzacja przez `candle_nn::Dropout`
3. **Learning rate scheduler**: Redukcja LR przy plateau
4. **Data augmentation**: Losowa permutacja kolejności liczb

### 11.3 Monitoring produkcyjny

```rust
// Dodaj metryki Prometheus
// W serwisie inferencyjnym monitoruj:
// - model_inference_duration_seconds
// - model_prediction_count_total
// - model_load_time_seconds
```

---

## 12. Podsumowanie

Ten plan implementacji zapewnia:

1. **Czysto Rust'owa implementacja** - brak zależności od Pythona
2. **Integracja z istniejącą bazą MySQL** - sqlx async
3. **Kompatybilność z serwisem inferencyjnym** - identyczna architektura modelu
4. **Produkcyjna jakość** - walidacja, early stopping, metryki
5. **Łatwość użycia** - CLI z sensownymi domyślnymi wartościami

Pipeline jest gotowy do wdrożenia i może być rozszerzany o bardziej zaawansowane techniki ML w przyszłości.
