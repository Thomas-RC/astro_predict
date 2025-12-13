# Plan architektury REST API i serwisów

## 1. Przegląd

Aplikacja "Asystent Gier Liczbowych" wykorzystuje **architekturę hybrydową** łączącą szablony Blade renderowane po stronie serwera z Alpine.js dla interaktywnych komponentów. NIE jest to pełne SPA.

**Strategia routingu:**
- **Web Routes (Laravel)**: Obsługują nawigację między stronami, autentykację i renderowanie widoków Blade
- **API Routes**: Obsługują żądania AJAX z komponentów Alpine.js oraz wewnętrzną komunikację między serwisami

**Autentykacja:**
- Sesje webowe przez Laravel Session Driver (przechowywane w bazie danych)
- Autentykacja API przez Sanctum (sesyjna dla żądań z tej samej domeny)

**Kluczowe decyzje architektoniczne:**
- Wszystkie kosztowne operacje (inferencja ML, interpretacja AI) są orkiestrowane przez pojedynczy endpoint `/api/predict`
- Wewnętrzne endpointy dla cron jobów używają autentykacji przez shared-secret
- API Resources transformują dane, ukrywając wrażliwe pola (`prompt_hash`, surowe `ml_scores`)

---

## 2. Zasoby i endpointy

### 2.1 Tabela podsumowująca endpointy

| Metoda | Endpoint | Opis | Autentykacja |
|--------|----------|------|--------------|
| **Sesje predykcji** ||||
| POST | `/api/sessions` | Tworzenie nowej sesji (generowanie strategii) | Wymagana |
| GET | `/api/sessions` | Lista sesji użytkownika (paginowana) | Wymagana |
| GET | `/api/sessions/{id}` | Szczegóły sesji | Wymagana |
| PUT | `/api/sessions/{id}` | Aktualizacja sesji (tylko dream_text przed weryfikacją) | Wymagana |
| DELETE | `/api/sessions/{id}` | Usunięcie sesji i kuponów | Wymagana |
| **Kupony** ||||
| GET | `/api/sessions/{sessionId}/coupons` | Lista kuponów sesji | Wymagana |
| GET | `/api/coupons/{id}` | Szczegóły kuponu | Wymagana |
| **Użytkownicy** ||||
| GET | `/api/user` | Profil aktualnego użytkownika | Wymagana |
| PUT | `/api/user` | Pełna aktualizacja profilu | Wymagana |
| PATCH | `/api/user` | Częściowa aktualizacja profilu | Wymagana |
| DELETE | `/api/user` | Usunięcie konta (RODO) | Wymagana |
| **Losowania** ||||
| GET | `/api/draws` | Lista losowań (paginowana) | Publiczny |
| GET | `/api/draws/latest` | Najnowsze losowanie | Publiczny |
| GET | `/api/draws/{id}` | Szczegóły losowania | Publiczny |
| **Statystyki** ||||
| GET | `/api/stats` | Statystyki użytkownika | Wymagana |
| GET | `/api/stats/global` | Globalne statystyki systemu | Publiczny |
| **Wewnętrzne (Cron)** ||||
| POST | `/internal/draws/sync` | Synchronizacja losowań | Internal Secret |
| POST | `/internal/coupons/verify` | Weryfikacja kuponów | Internal Secret |

---

### 2.2 Zasób sesji predykcji (PredictionSession)

#### POST /api/sessions
**Cel:** Tworzenie nowej sesji predykcji i generowanie strategii liczb loteryjnych (CREATE). Wywoływany przez komponent formularza Alpine.js.

**Ciało żądania:**
```json
{
  "dream_text": "string|nullable",
  "budget": "number",
  "target_draw_date": "string (YYYY-MM-DD)",
  "target_time_slot": "string (afternoon|evening)"
}
```

**Reguły walidacji (FormRequest: `StorePredictionRequest`):**
| Pole | Reguły |
|------|--------|
| `dream_text` | nullable, string, min:10, max:500 |
| `budget` | required, numeric, min:7.50 (3 kupony × 2.50 PLN) |
| `target_draw_date` | required, date, after_or_equal:today |
| `target_time_slot` | required, in:afternoon,evening |

**Integracja z serwisami:**
1. **RustMLService**: `POST http://ml:3000/predict` → otrzymuje 80 wyników prawdopodobieństwa
2. **VertexAIService**: Gemini 1.5 API → interpretuje sen, wybiera 5 liczb z top-20 ML
3. **StatsEngine**: Lokalne obliczenia → identyfikuje zimne liczby dla strategii SHADOW
4. **NumerologyService**: Lokalne obliczenia → oblicza Liczbę Drogi Życia dla strategii ASTRO

**Struktura odpowiedzi (PredictionSessionResource):**
```json
{
  "data": {
    "id": 123,
    "created_at": "2024-01-15T14:30:00Z",
    "target_draw": {
      "date": "2024-01-16",
      "time_slot": "evening"
    },
    "budget": {
      "total": 50.00,
      "currency": "PLN"
    },
    "baskets": {
      "core": {
        "allocation_percent": 20,
        "coupon_count": 4,
        "coupons": [
          {
            "id": 456,
            "numbers": [12, 23, 45, 67, 78],
            "confidence": 0.7823
          }
        ],
        "explanation": "Na podstawie analizy ML i symboliki snu..."
      },
      "shadow": {
        "allocation_percent": 30,
        "coupon_count": 6,
        "coupons": [
          {
            "id": 457,
            "numbers": [3, 17, 29, 55, 71],
            "confidence": null
          }
        ],
        "explanation": "Zimne liczby wykazujące potencjał powrotu do średniej..."
      },
      "astro": {
        "allocation_percent": 50,
        "coupon_count": 10,
        "coupons": [
          {
            "id": 458,
            "numbers": [7, 14, 28, 42, 63],
            "confidence": null
          }
        ],
        "explanation": "Liczba Drogi Życia 7, szczęśliwe liczby zodiakalne..."
      }
    },
    "ai_available": true
  }
}
```

**Odpowiedzi błędów:**
| Kod | Scenariusz | Ciało |
|-----|------------|-------|
| 422 | Walidacja nieudana | `{"message": "...", "errors": {...}}` |
| 429 | Przekroczony limit żądań | `{"message": "Zbyt wiele żądań. Spróbuj ponownie za X sekund."}` |
| 503 | Serwis ML niedostępny | `{"message": "Serwis tymczasowo niedostępny.", "code": "ML_SERVICE_DOWN"}` |

---

#### GET /api/sessions
**Cel:** Pobieranie paginowanej listy sesji predykcji użytkownika (INDEX). Używany przez komponent Alpine.js na stronie historii.

**Parametry zapytania:**
| Parametr | Typ | Domyślnie | Opis |
|----------|-----|-----------|------|
| `page` | int | 1 | Numer strony |
| `per_page` | int | 10 | Elementów na stronę (max: 50) |

**Struktura odpowiedzi (PredictionSessionCollection):**
```json
{
  "data": [
    {
      "id": 123,
      "created_at": "2024-01-15T14:30:00Z",
      "target_draw": {
        "date": "2024-01-16",
        "time_slot": "evening"
      },
      "budget": 50.00,
      "coupon_count": 20,
      "hit_summary": {
        "total_hits": 2,
        "hit_3": 2,
        "hit_4": 0,
        "hit_5": 0
      },
      "status": "verified"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 10,
    "total": 48
  }
}
```

---

#### GET /api/sessions/{id}
**Cel:** Pobieranie szczegółowego widoku konkretnej sesji predykcji ze wszystkimi kuponami (SHOW).

**Struktura odpowiedzi:**
```json
{
  "data": {
    "id": 123,
    "created_at": "2024-01-15T14:30:00Z",
    "dream_text": "Śniłem, że latałem nad górami...",
    "target_draw": {
      "date": "2024-01-16",
      "time_slot": "evening"
    },
    "budget": 50.00,
    "baskets": {
      "core": {
        "coupons": [
          {
            "id": 456,
            "numbers": [12, 23, 45, 67, 78],
            "confidence": 0.7823,
            "status": "hit_3",
            "verified_at": "2024-01-16T22:15:00Z"
          }
        ]
      },
      "shadow": { /* ... */ },
      "astro": { /* ... */ }
    },
    "draw_result": {
      "numbers": [12, 23, 33, 67, 80],
      "drawn_at": "2024-01-16T22:00:00Z"
    }
  }
}
```

**Odpowiedzi błędów:**
| Kod | Scenariusz |
|-----|------------|
| 404 | Sesja nie znaleziona lub należy do innego użytkownika |

---

#### PUT /api/sessions/{id}
**Cel:** Pełna aktualizacja sesji predykcji (UPDATE). Dozwolona tylko przed weryfikacją kuponów.

**Ciało żądania:**
```json
{
  "dream_text": "Zaktualizowany opis snu..."
}
```

**Reguły walidacji (FormRequest: `UpdatePredictionRequest`):**
| Pole | Reguły |
|------|--------|
| `dream_text` | nullable, string, min:10, max:500 |

**Warunki:**
- Sesja musi należeć do zalogowanego użytkownika
- Wszystkie kupony sesji muszą mieć `status = 'pending'` (nie zweryfikowane)

**Odpowiedź:** Zaktualizowany zasób sesji (jak GET /api/sessions/{id})

**Odpowiedzi błędów:**
| Kod | Scenariusz |
|-----|------------|
| 404 | Sesja nie znaleziona lub należy do innego użytkownika |
| 409 | Konflikt - sesja już zweryfikowana, edycja niemożliwa |
| 422 | Walidacja nieudana |

---

#### DELETE /api/sessions/{id}
**Cel:** Usuwanie sesji predykcji i wszystkich powiązanych kuponów (DESTROY).

**Odpowiedź:** `204 No Content`

**Odpowiedzi błędów:**
| Kod | Scenariusz |
|-----|------------|
| 404 | Sesja nie znaleziona lub należy do innego użytkownika |

---

### 2.3 Zasób kuponów (Coupon)

#### GET /api/sessions/{sessionId}/coupons
**Cel:** Pobieranie listy kuponów dla danej sesji (INDEX zagnieżdżony).

**Parametry zapytania:**
| Parametr | Typ | Domyślnie | Opis |
|----------|-----|-----------|------|
| `strategy` | string | null | Filtruj po strategii: core, shadow, astro |
| `status` | string | null | Filtruj po statusie: pending, lost, hit_3, hit_4, hit_5 |

**Struktura odpowiedzi (CouponCollection):**
```json
{
  "data": [
    {
      "id": 456,
      "strategy": "core",
      "numbers": [12, 23, 45, 67, 78],
      "ml_confidence": 0.7823,
      "status": "pending",
      "target_draw": {
        "date": "2024-01-16",
        "time_slot": "evening"
      },
      "verified_at": null,
      "created_at": "2024-01-15T14:30:00Z"
    }
  ],
  "meta": {
    "total": 20,
    "by_strategy": {
      "core": 4,
      "shadow": 6,
      "astro": 10
    }
  }
}
```

**Odpowiedzi błędów:**
| Kod | Scenariusz |
|-----|------------|
| 404 | Sesja nie znaleziona lub należy do innego użytkownika |

---

#### GET /api/coupons/{id}
**Cel:** Pobieranie szczegółów pojedynczego kuponu (SHOW).

**Struktura odpowiedzi (CouponResource):**
```json
{
  "data": {
    "id": 456,
    "session_id": 123,
    "strategy": "core",
    "numbers": [12, 23, 45, 67, 78],
    "ml_confidence": 0.7823,
    "status": "hit_3",
    "target_draw": {
      "date": "2024-01-16",
      "time_slot": "evening"
    },
    "draw_result": {
      "numbers": [12, 23, 33, 67, 80],
      "matching_numbers": [12, 23, 67],
      "match_count": 3
    },
    "verified_at": "2024-01-16T22:15:00Z",
    "created_at": "2024-01-15T14:30:00Z"
  }
}
```

**Odpowiedzi błędów:**
| Kod | Scenariusz |
|-----|------------|
| 404 | Kupon nie znaleziony lub należy do innego użytkownika |

---

### 2.4 Zasób statystyk użytkownika (Stats)

#### GET /api/stats
**Cel:** Pobieranie zagregowanych statystyk dla strategii uwierzytelnionego użytkownika (SHOW - singleton).

**Struktura odpowiedzi:**
```json
{
  "data": {
    "total_sessions": 48,
    "total_coupons": 960,
    "by_strategy": {
      "core": {
        "coupon_count": 192,
        "hits": { "hit_3": 15, "hit_4": 2, "hit_5": 0 },
        "hit_rate": 0.0885
      },
      "shadow": {
        "coupon_count": 288,
        "hits": { "hit_3": 12, "hit_4": 1, "hit_5": 0 },
        "hit_rate": 0.0451
      },
      "astro": {
        "coupon_count": 480,
        "hits": { "hit_3": 20, "hit_4": 0, "hit_5": 0 },
        "hit_rate": 0.0417
      }
    },
    "period": {
      "from": "2024-01-01",
      "to": "2024-01-15"
    }
  }
}
```

---

#### GET /api/stats/global
**Cel:** Pobieranie globalnych statystyk systemu (publiczny endpoint).

**Struktura odpowiedzi:**
```json
{
  "data": {
    "total_users": 1250,
    "total_sessions": 5840,
    "total_coupons": 116800,
    "global_hit_rate": {
      "hit_3": 0.0654,
      "hit_4": 0.0023,
      "hit_5": 0.00006
    },
    "best_strategy": "core",
    "draws_in_database": 3650,
    "last_draw": {
      "date": "2024-01-15",
      "time_slot": "evening"
    }
  }
}
```

---

### 2.5 Zasób profilu użytkownika (User)

#### GET /api/user
**Cel:** Pobieranie danych profilu aktualnego użytkownika (SHOW - singleton).

**Struktura odpowiedzi:**
```json
{
  "data": {
    "id": 1,
    "email": "user@example.com",
    "name": "Jan Kowalski",
    "birth_date": "1990-05-15",
    "zodiac_sign": "Byk",
    "life_path_number": 7,
    "created_at": "2024-01-01T10:00:00Z"
  }
}
```

---

#### PUT /api/user
**Cel:** Pełna aktualizacja profilu użytkownika (UPDATE).

**Ciało żądania:**
```json
{
  "name": "Jan Kowalski",
  "birth_date": "1990-05-15"
}
```

**Reguły walidacji (FormRequest: `UpdateProfileRequest`):**
| Pole | Reguły |
|------|--------|
| `name` | required, string, max:255 |
| `birth_date` | required, date, before:-18 years |

**Odpowiedź:** Zaktualizowany zasób użytkownika (jak GET /api/user)

---

#### PATCH /api/user
**Cel:** Częściowa aktualizacja profilu użytkownika (PATCH).

**Ciało żądania:**
```json
{
  "birth_date": "1990-05-15"
}
```

**Reguły walidacji (FormRequest: `PatchProfileRequest`):**
| Pole | Reguły |
|------|--------|
| `name` | sometimes, string, max:255 |
| `birth_date` | sometimes, date, before:-18 years |

**Odpowiedź:** Zaktualizowany zasób użytkownika (jak GET /api/user)

---

#### DELETE /api/user
**Cel:** Usuwanie konta użytkownika i anonimizacja powiązanych danych (zgodność z RODO).

**Ciało żądania:**
```json
{
  "confirmation": "USUŃ"
}
```

**Zachowanie:**
1. Soft-delete rekordu użytkownika (timestamp `deleted_at`)
2. `prediction_sessions.user_id` ustawione na NULL (FK ON DELETE SET NULL)
3. Kupony zachowane do analizy statystycznej (zanonimizowane)
4. Unieważnienie wszystkich sesji
5. Wysłanie emaila potwierdzającego

**Odpowiedź:** `204 No Content`

---

### 2.6 Zasób losowań (Draw) - tylko do odczytu

#### GET /api/draws
**Cel:** Pobieranie paginowanej historii losowań (INDEX).

**Parametry zapytania:**
| Parametr | Typ | Domyślnie | Opis |
|----------|-----|-----------|------|
| `page` | int | 1 | Numer strony |
| `per_page` | int | 20 | Elementów na stronę (max: 100) |
| `from` | date | null | Filtruj od daty |
| `to` | date | null | Filtruj do daty |
| `time_slot` | string | null | Filtruj po slocie: afternoon, evening |

**Struktura odpowiedzi (DrawCollection):**
```json
{
  "data": [
    {
      "id": 5678,
      "draw_date": "2024-01-15",
      "time_slot": "evening",
      "numbers": [12, 23, 45, 67, 78],
      "created_at": "2024-01-15T22:05:00Z"
    },
    {
      "id": 5677,
      "draw_date": "2024-01-15",
      "time_slot": "afternoon",
      "numbers": [5, 18, 33, 56, 72],
      "created_at": "2024-01-15T14:05:00Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 183,
    "per_page": 20,
    "total": 3650
  }
}
```

---

#### GET /api/draws/latest
**Cel:** Pobieranie najnowszego wyniku losowania (SHOW - specjalny endpoint).

**Struktura odpowiedzi:**
```json
{
  "data": {
    "id": 5678,
    "draw_date": "2024-01-15",
    "time_slot": "evening",
    "numbers": [12, 23, 45, 67, 78],
    "created_at": "2024-01-15T22:05:00Z"
  }
}
```

---

#### GET /api/draws/{id}
**Cel:** Pobieranie szczegółów konkretnego losowania (SHOW).

**Struktura odpowiedzi (DrawResource):**
```json
{
  "data": {
    "id": 5678,
    "draw_date": "2024-01-15",
    "time_slot": "evening",
    "numbers": [12, 23, 45, 67, 78],
    "statistics": {
      "hot_numbers": [12, 23, 45],
      "cold_numbers": [67, 78],
      "avg_sum": 225,
      "actual_sum": 225
    },
    "created_at": "2024-01-15T22:05:00Z"
  }
}
```

**Odpowiedzi błędów:**
| Kod | Scenariusz |
|-----|------------|
| 404 | Losowanie nie znalezione |

---

## 3. Integracja z serwisami zewnętrznymi

### 3.1 Serwis ML w Rust (Axum)

**Bazowy URL:** `http://ml:3000` (wewnętrzna sieć Docker)

**Kontrakt:**

```
POST /predict
Content-Type: application/json

Żądanie:
{
  "recent_draws": [
    {"date": "2024-01-15", "slot": "evening", "numbers": [12, 23, 45, 67, 78]},
    {"date": "2024-01-15", "slot": "afternoon", "numbers": [5, 18, 33, 56, 72]},
    // ... ostatnie 30 losowań
  ],
  "target_date": "2024-01-16",
  "target_slot": "evening"
}

Odpowiedź (200 OK):
{
  "scores": [0.0123, 0.0089, ..., 0.0156],  // 80 floatów dla liczb 1-80
  "inference_time_ms": 23
}
```

**Klasa serwisu Laravel: `App\Services\RustMLService`**
```php
class RustMLService
{
    public function __construct(
        private HttpClient $http,
        private string $baseUrl,
        private int $timeout = 5000
    ) {}

    public function predict(Collection $recentDraws, Carbon $targetDate, string $slot): MLPredictionResult
    {
        $response = $this->http
            ->timeout($this->timeout)
            ->post("{$this->baseUrl}/predict", [
                'recent_draws' => $recentDraws->toArray(),
                'target_date' => $targetDate->toDateString(),
                'target_slot' => $slot,
            ]);

        if ($response->failed()) {
            throw new MLServiceUnavailableException();
        }

        return new MLPredictionResult($response->json());
    }
}
```

---

### 3.2 Google Vertex AI (Gemini 1.5)

**Integracja:** Przez SDK PHP `google/cloud-aiplatform`

**Kontrakt:**

```
Endpoint: Vertex AI Gemini API
Model: gemini-1.5-flash (lub gemini-1.5-pro dla złożonych snów)

Szablon promptu:
"""
Jesteś interpretatorem snów dla systemu wyboru liczb loteryjnych.

Sen użytkownika: "{dream_text}"

Dostępne liczby (uporządkowane wg prawdopodobieństwa statystycznego):
{top_20_numbers_from_ml}

Wybierz dokładnie 5 liczb z powyższej listy, które najlepiej pasują do symboliki snu.
Podaj jednozdaniowe wyjaśnienie.

Odpowiedz w formacie JSON:
{
  "numbers": [n1, n2, n3, n4, n5],
  "explanation": "..."
}
"""

Odpowiedź:
{
  "numbers": [12, 23, 45, 67, 78],
  "explanation": "Sny o lataniu symbolizują ambicję; góry reprezentują pokonane wyzwania - liczby 12 i 78 odzwierciedlają cykle wznoszenia i ukończenia."
}
```

**Klasa serwisu Laravel: `App\Services\VertexAIService`**
```php
class VertexAIService
{
    private const TIMEOUT_SECONDS = 10;

    public function interpretDream(string $dreamText, array $topMLNumbers): DreamInterpretationResult
    {
        try {
            $response = $this->client->generateContent([
                'contents' => $this->buildPrompt($dreamText, $topMLNumbers),
            ]);

            return DreamInterpretationResult::fromGeminiResponse($response);
        } catch (TimeoutException $e) {
            throw new GeminiUnavailableException('Przekroczono czas interpretacji snu');
        }
    }
}
```

---

## 4. Obsługa błędów i fallbacki

### 4.1 Macierz strategii fallback

| Serwis | Typ błędu | Zachowanie fallback | Komunikat dla użytkownika |
|--------|-----------|---------------------|---------------------------|
| Rust ML | Timeout (5s) | **KRYTYCZNY** - Brak fallbacku | "Serwis niedostępny. Spróbuj ponownie później." |
| Rust ML | Błąd 500 | **KRYTYCZNY** - Brak fallbacku | "Serwis niedostępny. Spróbuj ponownie później." |
| Gemini | Timeout (10s) | Użyj top-5 wyników ML bezpośrednio | "Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej." |
| Gemini | Limit żądań | Użyj top-5 wyników ML bezpośrednio | "Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej." |
| Gemini | Nieprawidłowa odpowiedź | Użyj top-5 wyników ML bezpośrednio | "Interpretacja snu tymczasowo niedostępna. Używam analizy statystycznej." |

### 4.2 Format odpowiedzi błędów

Wszystkie błędy API mają spójny format:

```json
{
  "message": "Czytelny komunikat błędu",
  "code": "KOD_MASZYNOWY",
  "errors": {
    "nazwa_pola": ["Błąd walidacji 1", "Błąd walidacji 2"]
  }
}
```

**Kody błędów:**
| Kod | Status HTTP | Opis |
|-----|-------------|------|
| `VALIDATION_ERROR` | 422 | Walidacja żądania nieudana |
| `ML_SERVICE_DOWN` | 503 | Serwis ML w Rust niedostępny |
| `AI_SERVICE_DEGRADED` | 200 | Gemini niedostępny, użyto fallbacku (zwracane w ciele odpowiedzi) |
| `RATE_LIMITED` | 429 | Zbyt wiele żądań |
| `UNAUTHORIZED` | 401 | Wymagana autentykacja |
| `FORBIDDEN` | 403 | Odmowa dostępu |
| `NOT_FOUND` | 404 | Zasób nie znaleziony |

### 4.3 Strategia ponownych prób

**Serwis ML:**
- Powtórzenia: 2 próby
- Backoff: 100ms, 500ms
- Circuit breaker: Otwarty po 5 błędach w 30s

**Serwis Gemini:**
- Powtórzenia: 1 próba
- Backoff: brak (natychmiastowy fallback)
- Brak circuit breakera (graceful degradation)

---

## 5. Bezpieczeństwo i optymalizacja

### 5.1 Limitowanie żądań (Rate Limiting)

| Endpoint | Limit | Okno czasowe | Powód |
|----------|-------|--------------|-------|
| `POST /api/predict` | 10 żądań | 1 minuta | Kosztowne operacje AI/ML |
| `GET /api/*` | 60 żądań | 1 minuta | Standardowe operacje odczytu |
| `DELETE /api/user` | 1 żądanie | 1 godzina | Usuwanie konta |

**Implementacja:**
```php
// routes/api.php
Route::middleware(['auth:sanctum', 'throttle:predict'])->group(function () {
    Route::post('/predict', PredictionController::class);
});

// app/Providers/AppServiceProvider.php
RateLimiter::for('predict', function (Request $request) {
    return Limit::perMinute(10)->by($request->user()->id);
});
```

### 5.2 Autentykacja i middleware

**Stos middleware:**
```php
Route::middleware([
    'auth:sanctum',           // Autentykacja sesyjna przez Sanctum
    'verified.birthdate',     // Upewnia się, że birth_date jest ustawione dla strategii ASTRO
    'throttle:api',           // Limitowanie żądań
])->group(function () {
    // Chronione trasy API
});
```

**Trasy wewnętrzne (Cron Jobs):**
```php
Route::middleware(['internal'])->prefix('internal')->group(function () {
    Route::post('/draws/sync', DrawSyncController::class);
    Route::post('/coupons/verify', CouponVerificationController::class);
});

// InternalMiddleware.php
public function handle($request, Closure $next)
{
    $secret = $request->header('X-Internal-Secret');
    if ($secret !== config('services.internal.secret')) {
        abort(403, 'Nieprawidłowy wewnętrzny sekret');
    }
    return $next($request);
}
```

### 5.3 Ochrona danych (API Resources)

**Ukryte pola:**
- `prompt_hash` - Wewnętrzny klucz cache'owania
- `ml_scores` - Surowa tablica 80 floatów (zbyt szczegółowe, potencjalna własność intelektualna)
- `gemini_response` - Pełna odpowiedź API (tylko do audytu)

**Transformowane pola:**
- `ml_confidence` → zaokrąglone do 4 miejsc po przecinku
- `birth_date` → eksponuj tylko pochodne `zodiac_sign` i `life_path_number`

### 5.4 Strategia cache'owania

| Dane | Czas cache'owania | Unieważnienie |
|------|-------------------|---------------|
| Wyniki losowań | 24 godziny | Przy nowej synchronizacji losowań |
| Statystyki użytkownika | 5 minut | Przy utworzeniu nowej sesji |
| Predykcje ML | Brak | Real-time (bezstanowe) |
| Odpowiedzi Gemini | Wg `prompt_hash` | TTL 7 dni |

**Cache'owanie hash promptu:**
```php
// Unikaj duplikatów wywołań Gemini dla identycznych snów
$hash = hash('sha256', $dreamText . $targetDate . $slot);
$cached = Cache::get("gemini:{$hash}");

if ($cached) {
    return DreamInterpretationResult::fromCache($cached);
}
```

### 5.5 Przykłady walidacji żądań

**StorePredictionRequest:**
```php
class StorePredictionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'dream_text' => ['nullable', 'string', 'min:10', 'max:500'],
            'budget' => ['required', 'numeric', 'min:7.50', 'max:1000'],
            'target_draw_date' => ['required', 'date', 'after_or_equal:today', 'before:+7 days'],
            'target_time_slot' => ['required', Rule::in(['afternoon', 'evening'])],
        ];
    }

    public function messages(): array
    {
        return [
            'budget.min' => 'Minimalny budżet to 7.50 PLN (3 kupony × 2.50 PLN).',
            'dream_text.min' => 'Opis snu musi mieć co najmniej 10 znaków.',
        ];
    }
}
```

---

## 6. Wewnętrzne endpointy serwisowe

### 6.1 Synchronizacja losowań

#### POST /internal/draws/sync
**Cel:** Wyzwalany przez cron job o 14:15 i 22:15 do pobierania najnowszych wyników losowań.

**Wyzwalacz:** Laravel Scheduler
```php
// app/Console/Kernel.php
$schedule->command('draws:sync afternoon')->dailyAt('14:15');
$schedule->command('draws:sync evening')->dailyAt('22:15');
```

**Zachowanie:**
1. Pobierz najnowsze wyniki z zewnętrznego źródła (parser mbnet)
2. Wstaw nowy rekord losowania do tabeli `draws`
3. Wyzwól job weryfikacji kuponów

---

### 6.2 Weryfikacja kuponów

#### POST /internal/coupons/verify
**Cel:** Weryfikacja oczekujących kuponów względem wyników losowań.

**Ciało żądania:**
```json
{
  "draw_date": "2024-01-15",
  "time_slot": "evening"
}
```

**Zachowanie:**
1. Zapytaj o kupony ze `status = 'pending'` dla docelowego losowania
2. Porównaj liczby każdego kuponu z wynikiem losowania
3. Zaktualizuj status: `lost`, `hit_3`, `hit_4` lub `hit_5`
4. Ustaw timestamp `verified_at`

**Przykład SQL:**
```sql
UPDATE coupons c
JOIN draws d ON c.target_draw_date = d.draw_date
            AND c.target_time_slot = d.time_slot
SET c.status = CASE
    WHEN (/* 5 trafień */) THEN 'hit_5'
    WHEN (/* 4 trafienia */) THEN 'hit_4'
    WHEN (/* 3 trafienia */) THEN 'hit_3'
    ELSE 'lost'
END,
c.verified_at = NOW()
WHERE c.status = 'pending'
  AND c.target_draw_date = ?
  AND c.target_time_slot = ?;
```

---

## 7. Strategia wersjonowania API

**Aktualnie:** Brak wersjonowania (faza MVP)

**Przyszłość:** Wersjonowanie przez prefiks URL gdy potrzebne zmiany łamiące kompatybilność
```
/api/v1/predict
/api/v2/predict
```

**Polityka wycofywania:**
- 3-miesięczne wyprzedzenie przed usunięciem przestarzałych endpointów
- Nagłówek `Sunset` dla przestarzałych endpointów
- Changelog API prowadzony w dokumentacji
