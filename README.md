# Lottery Number Assistant

A web application that helps Multi Multi lottery players make informed decisions by combining ML-based statistical analysis, AI-powered dream interpretation, and numerology to generate lottery tickets across three distinct strategies.

## Table of Contents

- [Project Description](#project-description)
- [Tech Stack](#tech-stack)
- [Getting Started Locally](#getting-started-locally)
- [Available Scripts](#available-scripts)
- [Project Scope](#project-scope)
- [Project Status](#project-status)
- [License](#license)

## Project Description

Lottery Number Assistant solves the problem of players relying on blind guesses or spending excessive time on manual statistical analysis. The application provides:

- **ML-based predictions** - Neural network (MLP) analyzing historical draw patterns
- **Dream interpretation** - AI-powered (Gemini 1.5) interpretation of user dreams into lucky numbers
- **Numerology** - Personalized numbers based on birth date and zodiac sign
- **Budget management** - Automatic distribution across three basket strategies

The system generates tickets divided into three strategies:

| Strategy | Budget | Description |
|----------|--------|-------------|
| CORE | 20% | Numbers with high ML confidence matching dream symbolism |
| SHADOW | 30% | "Cold" numbers and statistical anomalies (mean reversion) |
| ASTRO | 50% | Pure numerology based on birth date and zodiac |

Target game: **Multi Multi** (5 numbers from 1-80, odds 1:1551)

## Tech Stack

### Backend
| Technology | Version | Purpose |
|------------|---------|---------|
| Laravel | 12.x | PHP framework - system orchestrator |
| PHP | 8.3 | Runtime environment |
| Laravel Socialite | 5.x | Google OAuth authentication |

### ML Engine
| Technology | Version | Purpose |
|------------|---------|---------|
| Rust | 1.83 | Programming language |
| Axum | 0.7 | HTTP framework |
| Candle | 0.8 | ML library (tensors, neural networks) |
| Tokio | 1.x | Async runtime |

### AI / LLM
| Technology | Purpose |
|------------|---------|
| Google Vertex AI | ML platform |
| Gemini 1.5 | Dream interpretation and number selection |

### Frontend
| Technology | Version | Purpose |
|------------|---------|---------|
| Blade | (Laravel) | Template engine |
| Tailwind CSS | 3.x | Utility-first CSS framework |
| Alpine.js | 3.x | Lightweight JS reactivity |

### Infrastructure
| Technology | Version | Purpose |
|------------|---------|---------|
| Docker | 24+ | Containerization |
| Docker Compose | 2.x | Container orchestration |
| Nginx | 1.24 | Reverse proxy |
| MySQL | 8.0 | Database |

## Getting Started Locally

### Prerequisites

- Docker 24+ and Docker Compose
- Git

### Installation

1. **Clone the repository:**
   ```bash
   git clone git@github.com:Thomas-RC/astro_predict.git
   cd astro_predict
   ```

2. **Create Laravel project and install dependencies:**
   ```bash
   make install
   ```

3. **Configure environment variables:**
   ```bash
   cp app/.env.example app/.env
   ```

   Edit `app/.env` and configure:
   ```env
   # Google OAuth
   GOOGLE_CLIENT_ID=your-google-client-id
   GOOGLE_CLIENT_SECRET=your-google-client-secret
   GOOGLE_REDIRECT_URI=http://localhost/auth/google/callback

   # Vertex AI (optional for development)
   GOOGLE_CLOUD_PROJECT=your-project-id
   ```

4. **Start the application:**
   ```bash
   make up
   ```

5. **Run database migrations:**
   ```bash
   make migrate
   ```

6. **Access the application:**
   - Web app: http://localhost
   - ML Service health: http://localhost:3000/health

## Available Scripts

All commands are executed via Makefile:

| Command | Description |
|---------|-------------|
| `make help` | Show all available commands |
| `make install` | First-time setup: create Laravel project and install dependencies |
| `make up` | Start all containers in detached mode |
| `make down` | Stop all containers |
| `make build` | Rebuild containers without cache |
| `make logs` | Show container logs (follow mode) |
| `make shell` | Open bash shell in PHP container |
| `make migrate` | Run database migrations |
| `make fresh` | Fresh migration with seeders |
| `make test` | Run PHPUnit tests |
| `make lint` | Run Laravel Pint code linter |

## Project Scope

### MVP Features

- [x] Docker infrastructure setup
- [x] Rust ML microservice scaffolding
- [ ] Google OAuth authentication
- [ ] User profile with birth date
- [ ] Ticket generation with 3 strategies (CORE/SHADOW/ASTRO)
- [ ] MLP model training and inference
- [ ] Dream interpretation via Gemini API
- [ ] Budget calculator and ticket distribution
- [ ] Session history with automatic hit tracking
- [ ] Account deletion (GDPR compliance)

### Out of Scope

- Automatic ticket purchase via lottery API
- Native mobile applications (iOS/Android)
- Social features (rankings, sharing)
- Advanced 3D visualizations
- Support for multiple lottery games
- Payment processing

## Project Status

🚧 **In Development** - Infrastructure setup phase

### Success Metrics

| Metric | Target |
|--------|--------|
| Strategy generation time | < 3 seconds |
| ML inference time | < 50ms |
| Session retention | 80% users save session |
| Application uptime | > 99% |
| Infrastructure cost | < €10/month |

## License

This project is proprietary software. All rights reserved.

---

📚 **Documentation:**
- [Product Requirements (PRD)](.ai/prd.md)
- [Technical Architecture](.ai/tech-stack.md)
