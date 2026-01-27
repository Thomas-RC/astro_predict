.PHONY: help install up down build logs shell migrate fresh test test-unit test-unit-coverage test-unit-filter test-feature test-all test-e2e test-e2e-headed test-e2e-debug test-e2e-report lint dev landing npm-install npm-build cache-clear \
        ml-build ml-train ml-train-db ml-train-gpu ml-download-data import-draws ml-shell ml-logs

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
	@echo "  make lint       - Run code linting"
	@echo "  make cache-clear - Clear all Laravel caches"
	@echo ""
	@echo "Test commands:"
	@echo "  make test                  - Run all tests"
	@echo "  make test-unit             - Run unit tests only (86 tests)"
	@echo "  make test-unit-coverage    - Run unit tests with coverage report (min 70%)"
	@echo "  make test-unit-filter TEST=NameTest - Run specific unit test class"
	@echo "  make test-feature          - Run feature tests only"
	@echo "  make test-all              - Run all tests with detailed output"
	@echo ""
	@echo "E2E Test commands (Playwright):"
	@echo "  make test-e2e              - Run E2E tests (headless)"
	@echo "  make test-e2e-headed       - Run E2E tests (headed mode - see browser)"
	@echo "  make test-e2e-debug        - Run E2E tests (debug mode - step by step)"
	@echo "  make test-e2e-report       - Open Playwright HTML report"
	@echo ""
	@echo "ML commands:"
	@echo "  make ml-build       - Rebuild ML service container"
	@echo "  make ml-download-data - Download historical lottery data"
	@echo "  make import-draws   - Download and import lottery data to database"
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

# ============================================================
# Test commands
# ============================================================

# Run all tests
test:
	docker compose exec php php artisan test

# Run unit tests only (86 tests)
test-unit:
	@echo "Running Unit Tests (86 tests)..."
	docker compose exec php php artisan test --testsuite=Unit

# Run unit tests with coverage (requires Xdebug)
test-unit-coverage:
	@echo "Running Unit Tests with Coverage (min 70%)..."
	docker compose exec php php artisan test --testsuite=Unit --coverage --min=70

# Run specific test class (usage: make test-unit-filter TEST=NumerologyServiceTest)
test-unit-filter:
	@if [ -z "$(TEST)" ]; then \
		echo "Error: TEST parameter required"; \
		echo "Usage: make test-unit-filter TEST=NumerologyServiceTest"; \
		exit 1; \
	fi
	@echo "Running test: $(TEST)..."
	docker compose exec php php artisan test --filter=$(TEST)

# Run feature tests only
test-feature:
	@echo "Running Feature Tests..."
	docker compose exec php php artisan test --testsuite=Feature

# Run all tests with detailed output
test-all:
	@echo "Running All Tests (verbose)..."
	docker compose exec php php artisan test --verbose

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
# E2E Test commands (Playwright)
# ============================================================

# Run E2E tests (headless)
test-e2e:
	@echo "Running E2E Tests (Playwright)..."
	docker compose exec php bash -c "cd /var/www/html && npx playwright test"

# Run E2E tests (headed mode - see browser)
test-e2e-headed:
	@echo "Running E2E Tests (headed mode)..."
	docker compose exec php bash -c "cd /var/www/html && npx playwright test --headed"

# Run E2E tests (debug mode - step by step)
test-e2e-debug:
	@echo "Running E2E Tests (debug mode)..."
	docker compose exec php bash -c "cd /var/www/html && npx playwright test --debug"

# Open Playwright HTML report
test-e2e-report:
	@echo "Opening Playwright HTML report..."
	docker compose exec php bash -c "cd /var/www/html && npx playwright show-report"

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

# Download and import lottery data to database
import-draws:
	@echo "Downloading lottery data from mbnet.com.pl..."
	curl -o ml-service/ml.txt http://mbnet.com.pl/ml.txt
	@echo "Data downloaded: $$(wc -l < ml-service/ml.txt) lines"
	@echo "Importing to database..."
	docker compose exec php php artisan draws:import
	@echo "Import complete!"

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
