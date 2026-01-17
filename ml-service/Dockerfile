# Build stage
FROM rust:1.87-slim AS builder

WORKDIR /app

# Install build dependencies
RUN apt-get update && apt-get install -y \
    pkg-config \
    libssl-dev \
    && rm -rf /var/lib/apt/lists/*

# Copy manifests
COPY Cargo.toml Cargo.lock ./

# Create dummy src for dependency caching
RUN mkdir -p src/bin && \
    echo "fn main() {}" > src/main.rs && \
    echo "fn main() {}" > src/bin/train.rs && \
    echo "pub mod train;" > src/lib.rs && \
    echo "pub const INPUT_SIZE: usize = 90;" > src/train.rs

# Build dependencies only (cached layer) - with database feature
RUN cargo build --release --features database && rm -rf src

# Copy actual source
COPY src ./src

# Build both binaries (train with database support)
RUN touch src/main.rs src/lib.rs src/bin/train.rs && \
    cargo build --release --bin ml-service && \
    cargo build --release --bin train --features database

# Runtime stage
FROM debian:bookworm-slim

RUN apt-get update && apt-get install -y \
    ca-certificates \
    libssl3 \
    curl \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Copy binaries from builder
COPY --from=builder /app/target/release/ml-service /app/ml-service
COPY --from=builder /app/target/release/train /app/train

# Copy model file if exists (optional)
COPY model.safetensors* /app/

# Create model directory and non-root user
RUN mkdir -p /app/model && \
    useradd -r -s /bin/false mluser && \
    chown -R mluser:mluser /app
USER mluser

EXPOSE 3000

CMD ["./ml-service"]
