.PHONY: help install up down build logs shell migrate fresh test lint dev landing npm-install npm-build cache-clear \
        ml-build ml-train ml-train-db ml-train-gpu ml-download-data ml-shell ml-logs

# Default target
help:
	@echo "Asystent Gier Liczbowych - Available commands:"
	@echo ""
	@echo "Docker commands:"
	@echo "  make install    - First-time setup: create Laravel project and install dependencies"
	@echo "  make up         - Start all containers"
	@echo "  make down       - Stop all containers"
	@echo "  make build      - Rebuild containers"
	@echo "  make logs       - Show container logs"
	@echo "  make shell      - Open shell in PHP container"
	@echo "  make migrate    - Run database migrations"
	@echo "  make fresh      - Fresh migration with seeders"
	@echo "  make test       - Run tests"
	@echo "  make lint       - Run code linting"
	@echo "  make cache-clear - Clear all Laravel caches"
	@echo ""
	@echo "ML commands:"
	@echo "  make ml-build       - Rebuild ML service container"
	@echo "  make ml-download-data - Download historical lottery data"
	@echo "  make ml-train       - Train model from file (CPU)"
	@echo "  make ml-train-db    - Train model from database (CPU, recommended)"
	@echo "  make ml-train-gpu   - Train model (GPU, requires NVIDIA Docker)"
	@echo "  make ml-shell       - Open shell in ML container"
	@echo "  make ml-logs        - Show ML service logs"
	@echo ""
	@echo "Frontend/Asset commands:"
	@echo "  make npm-install - Install Node.js dependencies"
	@echo "  make npm-build   - Build production assets"
	@echo "  make dev         - Start Vite dev server (requires npm-install first)"
	@echo "  make landing     - Start landing page (Vite + Laravel) in background"

# First-time setup
install:
	@echo "Cleaning app directory..."
	@rm -rf app/* app/.[!.]* 2>/dev/null || true
	@echo "Creating Laravel project..."
	docker compose run --rm php composer create-project laravel/laravel . --prefer-dist
	@echo "Installing additional packages..."
	docker compose run --rm php composer require laravel/socialite
	@echo "Setting permissions..."
	docker compose run --rm php chmod -R 775 storage bootstrap/cache
	@echo "Generating app key..."
	docker compose run --rm php php artisan key:generate
	@echo ""
	@echo "Installation complete! Run 'make up' to start the application."

# Start containers
up:
	docker compose up -d

# Stop containers
down:
	docker compose down

# Rebuild containers
build:
	docker compose build --no-cache

# Show logs
logs:
	docker compose logs -f

# Shell into PHP container
shell:
	docker compose exec php bash

# Run migrations
migrate:
	docker compose exec php php artisan migrate

# Fresh migration with seeders
fresh:
	docker compose exec php php artisan migrate:fresh --seed

# Run tests
test:
	docker compose exec php php artisan test

# Run linting
lint:
	docker compose exec php ./vendor/bin/pint

# Clear all caches
cache-clear:
	@echo "Clearing Laravel caches..."
	docker compose exec php php artisan cache:clear
	docker compose exec php php artisan config:clear
	docker compose exec php php artisan route:clear
	docker compose exec php php artisan view:clear
	@echo "Cache cleared successfully!"

# ============================================================
# ML Service commands
# ============================================================

# Rebuild ML service
ml-build:
	docker compose build --no-cache ml

# Download historical lottery data
ml-download-data:
	@echo "Downloading lottery data from mbnet.com.pl..."
	curl -o ml-service/ml.txt http://mbnet.com.pl/ml.txt
	@echo "Data saved to ml-service/ml.txt"
	@wc -l ml-service/ml.txt

# Train model from file (CPU)
ml-train:
	@echo "Training OracleBrain model from file (CPU)..."
	docker compose run --rm -v $(PWD)/ml-service:/data ml ./train \
		--data /data/ml.txt \
		--output /app/model/model.safetensors \
		--epochs 100
	@echo "Training complete!"

# Train model from database (CPU) - recommended
ml-train-db:
	@echo "Training OracleBrain model from database (CPU)..."
	docker compose run --rm ml ./train \
		--db "mysql://lottery:secret@db:3306/lottery" \
		--output /app/model/model.safetensors \
		--epochs 100
	@echo "Training complete!"

# Train model using GPU (requires nvidia-docker)
ml-train-gpu:
	@echo "Training OracleBrain model (GPU)..."
	docker compose run --rm --gpus all -v $(PWD)/ml-service:/data ml ./train \
		--gpu \
		--data /data/ml.txt \
		--output /app/model/model.safetensors \
		--epochs 100
	@echo "Training complete!"

# Shell into ML container
ml-shell:
	docker compose exec ml bash

# Show ML service logs
ml-logs:
	docker compose logs -f ml

# ============================================================
# Frontend/Asset commands
# ============================================================

# Install Node.js dependencies
npm-install:
	docker compose exec php bash -c "cd /var/www/html && npm install"

# Build production assets
npm-build:
	@echo "Building production assets..."
	docker compose exec php bash -c "cd /var/www/html && npm run build"
	@echo "Assets built successfully!"

# Start Vite dev server
dev:
	@echo "Starting Vite dev server..."
	docker compose exec php bash -c "cd /var/www/html && npm run dev"

# Start landing page (Vite + Laravel) in background
landing:
	@echo "Starting landing page in background..."
	docker compose up -d
	docker compose exec -d php bash -c "cd /var/www/html && npm run dev"
