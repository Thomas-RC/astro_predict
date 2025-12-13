# Schemat bazy danych - Asystent Gier Liczbowych

## 1. Diagram ERD (opis tekstowy)

### Tabela: `users`
| Kolumna | Typ | Atrybuty |
|---------|-----|----------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| google_id | VARCHAR(255) | UNIQUE, NOT NULL |
| email | VARCHAR(255) | UNIQUE, NOT NULL |
| name | VARCHAR(255) | NULL |
| birth_date | DATE | NULL |
| created_at | TIMESTAMP | NULL |
| updated_at | TIMESTAMP | NULL |
| deleted_at | TIMESTAMP | NULL (Soft Delete) |

### Tabela: `draws`
| Kolumna | Typ | Atrybuty |
|---------|-----|----------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| draw_date | DATE | NOT NULL |
| time_slot | ENUM('afternoon', 'evening') | NOT NULL |
| numbers | JSON | NOT NULL |
| n1 | TINYINT UNSIGNED | GENERATED (Virtual) |
| n2 | TINYINT UNSIGNED | GENERATED (Virtual) |
| n3 | TINYINT UNSIGNED | GENERATED (Virtual) |
| n4 | TINYINT UNSIGNED | GENERATED (Virtual) |
| n5 | TINYINT UNSIGNED | GENERATED (Virtual) |
| created_at | TIMESTAMP | NULL |
| updated_at | TIMESTAMP | NULL |

UNIQUE: `(draw_date, time_slot)`

### Tabela: `prediction_sessions`
| Kolumna | Typ | Atrybuty |
|---------|-----|----------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| user_id | BIGINT UNSIGNED | NULL, FOREIGN KEY → users(id) |
| dream_text | TEXT | NULL |
| budget | DECIMAL(10,2) | NOT NULL |
| target_draw_date | DATE | NOT NULL |
| target_time_slot | ENUM('afternoon', 'evening') | NOT NULL |
| gemini_response | JSON | NULL |
| prompt_hash | VARCHAR(64) | NULL |
| ml_scores | JSON | NULL |
| created_at | TIMESTAMP | NULL |
| updated_at | TIMESTAMP | NULL |

### Tabela: `coupons`
| Kolumna | Typ | Atrybuty |
|---------|-----|----------|
| id | BIGINT UNSIGNED | PRIMARY KEY, AUTO_INCREMENT |
| prediction_session_id | BIGINT UNSIGNED | NOT NULL, FOREIGN KEY → prediction_sessions(id) |
| strategy | ENUM('core', 'shadow', 'astro') | NOT NULL |
| numbers | JSON | NOT NULL |
| ml_confidence | DECIMAL(5,4) | NULL |
| status | ENUM('pending', 'lost', 'hit_3', 'hit_4', 'hit_5') | NOT NULL, DEFAULT 'pending' |
| target_draw_date | DATE | NOT NULL |
| target_time_slot | ENUM('afternoon', 'evening') | NOT NULL |
| verified_at | TIMESTAMP | NULL |
| created_at | TIMESTAMP | NULL |
| updated_at | TIMESTAMP | NULL |

---

## 2. Relacje

```
┌─────────────────┐       ┌─────────────────────┐       ┌─────────────────┐
│     users       │       │ prediction_sessions │       │     coupons     │
├─────────────────┤       ├─────────────────────┤       ├─────────────────┤
│ id         [PK] │──┐    │ id             [PK] │──┐    │ id         [PK] │
│ google_id  [UQ] │  │    │ user_id        [FK] │◄─┘    │ session_id [FK] │◄─┐
│ email      [UQ] │  │    │ dream_text          │       │ strategy        │  │
│ name            │  └───►│ budget              │       │ numbers         │  │
│ birth_date      │       │ target_draw_date    │       │ ml_confidence   │  │
│ deleted_at      │       │ target_time_slot    │       │ status          │  │
│ timestamps      │       │ gemini_response     │───────│ target_draw_*   │  │
└─────────────────┘       │ prompt_hash         │       │ verified_at     │  │
                          │ ml_scores           │       │ timestamps      │  │
                          │ timestamps          │       └─────────────────┘  │
                          └─────────────────────┘                            │
                                    │                                        │
                                    └────────────────────────────────────────┘

┌─────────────────┐
│     draws       │
├─────────────────┤
│ id         [PK] │
│ draw_date       │ ◄── Unique: (draw_date, time_slot)
│ time_slot       │
│ numbers         │
│ n1..n5 (virtual)│ ◄── Generated Columns
│ timestamps      │
└─────────────────┘
```

| Relacja | Typ | Opis |
|---------|-----|------|
| users → prediction_sessions | 1:N | Użytkownik może mieć wiele sesji predykcji |
| prediction_sessions → coupons | 1:N | Sesja generuje wiele kuponów (min. 3: Core, Shadow, Astro) |
| draws ↔ coupons | Logiczna | Powiązanie przez `(target_draw_date, target_time_slot)` |

---

## 3. Indeksy

| Tabela | Indeks | Kolumny | Cel |
|--------|--------|---------|-----|
| users | idx_users_google_id | google_id | Login OAuth |
| users | idx_users_email | email | Wyszukiwanie |
| draws | idx_draws_date_slot | (draw_date DESC, time_slot DESC) | Ostatnie losowanie dla ML |
| draws | idx_draws_n1..n5 | n1, n2, n3, n4, n5 (osobne) | StatsEngine - hot/cold |
| prediction_sessions | idx_sessions_user | (user_id, created_at DESC) | Historia użytkownika |
| prediction_sessions | idx_sessions_target | (target_draw_date, target_time_slot) | Grupowanie po losowaniu |
| coupons | idx_coupons_status | (status, target_draw_date, target_time_slot) | Cron weryfikacji |
| coupons | idx_coupons_session | prediction_session_id | FK lookup |

---

## 4. Kod SQL (DDL)

```sql
-- =====================================================
-- SCHEMAT BAZY DANYCH: Asystent Gier Liczbowych
-- Kompatybilny z: MySQL 8.0+ / MariaDB 10.5+
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------
-- Tabela: users
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `google_id` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NULL,
    `birth_date` DATE NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE INDEX `idx_users_google_id` (`google_id`),
    UNIQUE INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Tabela: draws (Historia losowań Multi Multi)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `draws` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `draw_date` DATE NOT NULL,
    `time_slot` ENUM('afternoon', 'evening') NOT NULL,
    `numbers` JSON NOT NULL COMMENT 'Array of 5 numbers [1-80]',

    -- Generated columns for SQL statistics (StatsEngine)
    `n1` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, '$[0]')) VIRTUAL,
    `n2` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, '$[1]')) VIRTUAL,
    `n3` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, '$[2]')) VIRTUAL,
    `n4` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, '$[3]')) VIRTUAL,
    `n5` TINYINT UNSIGNED GENERATED ALWAYS AS (JSON_EXTRACT(`numbers`, '$[4]')) VIRTUAL,

    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE INDEX `idx_draws_unique` (`draw_date`, `time_slot`),
    INDEX `idx_draws_date_slot` (`draw_date` DESC, `time_slot` DESC),
    INDEX `idx_draws_n1` (`n1`),
    INDEX `idx_draws_n2` (`n2`),
    INDEX `idx_draws_n3` (`n3`),
    INDEX `idx_draws_n4` (`n4`),
    INDEX `idx_draws_n5` (`n5`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Tabela: prediction_sessions
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `prediction_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL COMMENT 'Nullable for GDPR anonymization',
    `dream_text` TEXT NULL COMMENT 'User dream description (sensitive data)',
    `budget` DECIMAL(10,2) NOT NULL COMMENT 'Budget in PLN',
    `target_draw_date` DATE NOT NULL,
    `target_time_slot` ENUM('afternoon', 'evening') NOT NULL,
    `gemini_response` JSON NULL COMMENT 'Full Gemini API response for audit',
    `prompt_hash` VARCHAR(64) NULL COMMENT 'SHA256 hash for caching',
    `ml_scores` JSON NULL COMMENT 'Full ML ranking (80 floats)',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    INDEX `idx_sessions_user` (`user_id`, `created_at` DESC),
    INDEX `idx_sessions_target` (`target_draw_date`, `target_time_slot`),
    INDEX `idx_sessions_prompt_hash` (`prompt_hash`),

    CONSTRAINT `fk_sessions_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Tabela: coupons
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `coupons` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `prediction_session_id` BIGINT UNSIGNED NOT NULL,
    `strategy` ENUM('core', 'shadow', 'astro') NOT NULL,
    `numbers` JSON NOT NULL COMMENT 'Array of 5 numbers [1-80]',
    `ml_confidence` DECIMAL(5,4) NULL COMMENT 'Aggregated ML confidence (0.0000-1.0000)',
    `status` ENUM('pending', 'lost', 'hit_3', 'hit_4', 'hit_5') NOT NULL DEFAULT 'pending',
    `target_draw_date` DATE NOT NULL COMMENT 'Denormalized for query performance',
    `target_time_slot` ENUM('afternoon', 'evening') NOT NULL COMMENT 'Denormalized for query performance',
    `verified_at` TIMESTAMP NULL COMMENT 'When the result was checked',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    INDEX `idx_coupons_session` (`prediction_session_id`),
    INDEX `idx_coupons_status` (`status`, `target_draw_date`, `target_time_slot`),
    INDEX `idx_coupons_strategy` (`strategy`),

    CONSTRAINT `fk_coupons_session`
        FOREIGN KEY (`prediction_session_id`)
        REFERENCES `prediction_sessions` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Tabela: sessions (Laravel default - for web sessions)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_sessions_user_id` (`user_id`),
    INDEX `idx_sessions_last_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Tabela: cache (Laravel default)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `cache` (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
    `key` VARCHAR(255) NOT NULL,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Tabela: jobs (Laravel Queue)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_jobs_queue` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` VARCHAR(255) NOT NULL,
    `connection` TEXT NOT NULL,
    `queue` TEXT NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE INDEX `idx_failed_jobs_uuid` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
```

---

## 5. Przykładowe zapytania

### Cron weryfikacji trafień
```sql
SELECT c.*
FROM coupons c
WHERE c.status = 'pending'
  AND c.target_draw_date = CURDATE()
  AND c.target_time_slot = 'evening';
```

### ML Service - ostatnie losowanie
```sql
SELECT numbers
FROM draws
ORDER BY draw_date DESC, time_slot DESC
LIMIT 1;
```

### StatsEngine - hot/cold numbers (30 dni)
```sql
SELECT n1 AS number, COUNT(*) AS frequency
FROM draws
WHERE draw_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY n1
ORDER BY frequency DESC;
```

### Historia użytkownika
```sql
SELECT ps.*, COUNT(c.id) AS coupon_count
FROM prediction_sessions ps
LEFT JOIN coupons c ON c.prediction_session_id = ps.id
WHERE ps.user_id = ?
GROUP BY ps.id
ORDER BY ps.created_at DESC
LIMIT 10;
```

---

## 6. Uwagi implementacyjne

1. **RODO (usuwanie konta)**: FK `user_id` w `prediction_sessions` ma `ON DELETE SET NULL` - dane statystyczne zachowane, dane osobowe usunięte.

2. **Denormalizacja**: `target_draw_date` i `target_time_slot` zduplikowane w `coupons` dla wydajności Crona (unika JOIN z `prediction_sessions`).

3. **Generated Columns**: Kolumny `n1..n5` w `draws` są wirtualne (nie zajmują miejsca) i indeksowane dla StatsEngine.

4. **JSON vs relacje**: Liczby przechowywane jako JSON - są immutable po wygenerowaniu, więc nie ma sensu normalizować.
