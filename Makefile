.PHONY: help install up down build logs shell migrate fresh test lint dev landing npm-install cache-clear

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
	@echo "Development commands (local):"
	@echo "  make npm-install - Install Node.js dependencies"
	@echo "  make dev        - Start Vite dev server (requires npm-install first)"
	@echo "  make landing    - Start landing page (Vite + Laravel) in background"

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
