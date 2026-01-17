# Plan Implementacji Widoku: Profil Użytkownika

## 1. Przegląd

Widok profilu umożliwia zalogowanemu użytkownikowi przeglądanie i edycję swoich danych osobowych. Jest to kluczowy element aplikacji hybrydowej, łączący statyczne renderowanie Blade z dynamiczną interaktywnością Alpine.js.

**Cel widoku:**
- Wyświetlenie danych użytkownika (email, imię, data urodzenia, znak zodiaku, Liczba Drogi Życia)
- Edycja danych: imię i data urodzenia (z walidacją 18+)
- Opcje konta: wylogowanie i usunięcie konta (RODO)

**Rola w systemie:**
- **SSR (Blade)**: Renderowanie struktury formularza, read-only fields, layoutu
- **Alpine.js**: Zarządzanie stanem formularza, walidacja real-time, komunikacja z API, obsługa modali

---

## 2. Routing i Kontroler (Laravel)

### Route (web.php)
```php
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
});
```

**Middleware:**
- `auth:sanctum` - wymaga uwierzytelnienia przez Sanctum (sesja)

### Controller
**Klasa:** `App\Http\Controllers\ProfileController`

**Metoda:** `show()`
```php
public function show(Request $request)
{
    $user = $request->user()->load(''); // Eager loading jeśli potrzebne relacje

    return view('profile', [
        'user' => $user,
        'title' => 'Profil użytkownika'
    ]);
}
```

**Dane początkowe:**
- `$user` - model Eloquent z polami: id, name, email, birth_date, zodiac_sign, life_path_number, created_at

### View
**Plik:** `resources/views/profile.blade.php`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
layouts.app (Blade SSR)
└── profile.blade.php (Blade SSR + Alpine Islands)
    ├── Header Section (Blade Static)
    │   └── Tytuł "Profil użytkownika"
    │
    ├── Profile Form (Alpine x-data="profileEditor")
    │   ├── Read-only Section (Blade Static)
    │   │   ├── Email field
    │   │   ├── Znak zodiaku
    │   │   └── Liczba Drogi Życia
    │   │
    │   ├── Editable Section (Alpine Interactive)
    │   │   ├── Name input (x-model="name")
    │   │   ├── Birth Date input (x-model="birthDate")
    │   │   └── Save button (:disabled="!hasChanges || !isValid")
    │   │
    │   └── Account Actions (Alpine Interactive)
    │       ├── Logout button (form POST /logout)
    │       └── Delete Account button (@click="openDeleteModal")
    │
    └── Delete Account Modal (Alpine x-data="deleteAccountModal")
        └── <x-modal> component
            ├── Confirmation input (x-model="confirmationText")
            ├── Warning message
            └── Confirm/Cancel buttons
```

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### **profile.blade.php**
- **Ścieżka:** `resources/views/profile.blade.php`
- **Layout:** `@extends('layouts.app')`
- **Props/Zmienne:**
  - `$user` - obiekt użytkownika z kontrolera
  - `$title` - tytuł strony (opcjonalnie dla SEO)

**Struktura:**
```blade
@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-3xl">
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Profil użytkownika</h1>
        <p class="text-sm text-gray-600 mt-1">Zarządzaj swoimi danymi i preferencjami</p>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <!-- Alpine.js Profile Editor Component -->
        <div x-data="profileEditor(@json($user))">
            <!-- Read-only Section -->
            <div class="mb-6 pb-6 border-b border-gray-200">
                <!-- Email (read-only) -->
                <!-- Zodiac Sign (read-only) -->
                <!-- Life Path Number (read-only) -->
            </div>

            <!-- Editable Section -->
            <form @submit.prevent="save">
                <!-- Name Input -->
                <!-- Birth Date Input -->
                <!-- Save Button -->
            </form>

            <!-- Account Actions -->
            <div class="mt-8 pt-6 border-t border-gray-200">
                <!-- Logout Button -->
                <!-- Delete Account Button -->
            </div>
        </div>
    </div>
</div>

<!-- Delete Account Modal -->
<div x-data="deleteAccountModal">
    <x-modal name="delete-account" title="Usuń konto" max-width="md">
        <!-- Modal content -->
    </x-modal>
</div>
@endsection
```

#### **Modal Component (już istniejący)**
- **Ścieżka:** `resources/views/components/modal.blade.php`
- **Props:**
  - `name` (string) - unique identifier
  - `title` (string) - tytuł modala
  - `maxWidth` (string) - 'sm'|'md'|'lg'
- **Rola:** Reużywalny komponent modalny z obsługą Alpine.js events

---

### B. Komponenty Alpine.js (Logic)

#### **profileEditor** (główny komponent)

**Plik:** `resources/js/components/profileEditor.js`

**Struktura Danych (`x-data`):**
```javascript
Alpine.data('profileEditor', (user) => ({
    // Original state (immutable reference)
    originalUser: { ...user },

    // Editable fields
    name: user.name,
    birthDate: user.birth_date,

    // UI state
    saving: false,
    errors: {},

    // Computed properties
    get hasChanges() {
        return this.name !== this.originalUser.name
            || this.birthDate !== this.originalUser.birth_date;
    },

    get isValid() {
        return this.name.trim().length >= 2
            && this.name.trim().length <= 255
            && this.birthDate !== ''
            && this.isAtLeast18();
    },

    get age() {
        if (!this.birthDate) return null;
        const today = new Date();
        const birth = new Date(this.birthDate);
        let age = today.getFullYear() - birth.getFullYear();
        const monthDiff = today.getMonth() - birth.getMonth();
        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
            age--;
        }
        return age;
    },

    // Methods
    init() {
        // Component initialization
    },

    isAtLeast18() {
        return this.age >= 18;
    },

    async save() {
        if (!this.isValid || !this.hasChanges) return;

        this.saving = true;
        this.errors = {};

        try {
            const response = await fetch('/api/user', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    name: this.name,
                    birth_date: this.birthDate
                })
            });

            const data = await response.json();

            if (!response.ok) {
                if (response.status === 422) {
                    // Validation errors
                    this.errors = data.errors || {};
                    this.$dispatch('toast', {
                        type: 'error',
                        message: 'Popraw błędy w formularzu'
                    });
                } else {
                    throw new Error(data.message || 'Wystąpił błąd');
                }
            } else {
                // Success
                this.originalUser = { ...data.data };
                this.name = data.data.name;
                this.birthDate = data.data.birth_date;

                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Profil zaktualizowany pomyślnie'
                });
            }

        } catch (error) {
            this.$dispatch('toast', {
                type: 'error',
                message: error.message || 'Błąd połączenia. Spróbuj ponownie.'
            });
        } finally {
            this.saving = false;
        }
    },

    openDeleteModal() {
        this.$dispatch('open-modal', 'delete-account');
    }
}))
```

**Interakcje API:**
- **Endpoint:** `PUT /api/user`
- **Request Body:** `{ name: string, birth_date: string (YYYY-MM-DD) }`
- **Response 200:** `{ data: { id, name, email, birth_date, zodiac_sign, life_path_number, created_at } }`
- **Response 422:** `{ message: string, errors: { name?: string[], birth_date?: string[] } }`

**Persistence:** Brak (dane zapisywane tylko na serwerze)

---

#### **deleteAccountModal** (komponent usuwania konta)

**Plik:** `resources/js/components/deleteAccountModal.js`

**Struktura Danych (`x-data`):**
```javascript
Alpine.data('deleteAccountModal', () => ({
    confirmationText: '',
    deleting: false,

    get canDelete() {
        return this.confirmationText === 'USUŃ';
    },

    async confirmDelete() {
        if (!this.canDelete) return;

        this.deleting = true;

        try {
            const response = await fetch('/api/user', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    confirmation: this.confirmationText
                })
            });

            if (response.status === 204) {
                // Success - konto usunięte
                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Konto zostało usunięte. Za chwilę nastąpi przekierowanie...'
                });

                // Redirect po 2 sekundach
                setTimeout(() => {
                    window.location.href = '/';
                }, 2000);

            } else {
                const data = await response.json();
                throw new Error(data.message || 'Nie udało się usunąć konta');
            }

        } catch (error) {
            this.$dispatch('toast', {
                type: 'error',
                message: error.message
            });
            this.deleting = false;
        }
    },

    cancel() {
        this.confirmationText = '';
        this.$dispatch('close-modal', 'delete-account');
    }
}))
```

**Interakcje API:**
- **Endpoint:** `DELETE /api/user`
- **Request Body:** `{ confirmation: "USUŃ" }`
- **Response 204:** No Content (sukces)
- **Response 422:** `{ message: string, errors?: {...} }`

---

## 5. Przepływ Danych i Walidacja

### Initial State
**Wstrzyknięcie przez Blade:**
```blade
<div x-data="profileEditor(@json($user))">
```

**Obiekt `$user` zawiera:**
```json
{
  "id": 1,
  "name": "Jan Kowalski",
  "email": "jan@example.com",
  "birth_date": "1990-05-15",
  "zodiac_sign": "Byk",
  "life_path_number": 7,
  "created_at": "2024-01-01T10:00:00Z"
}
```

### Walidacja Frontend (Alpine.js)

**Reguły:**

1. **Name:**
   - Required
   - Min: 2 znaki
   - Max: 255 znaków
   - Sprawdzane w computed `isValid`

2. **Birth Date:**
   - Required
   - Format: YYYY-MM-DD (HTML5 date input)
   - User must be 18+ (computed `age`, metoda `isAtLeast18()`)

**Inline Validation:**
```blade
<!-- Name input -->
<div>
    <label for="name" class="block text-sm font-medium text-gray-700">Imię</label>
    <input
        type="text"
        id="name"
        x-model="name"
        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
        :class="{ 'border-red-500': errors.name }"
    >
    <p x-show="errors.name"
       x-text="errors.name?.[0]"
       class="mt-1 text-sm text-red-600"
       x-transition></p>
</div>

<!-- Birth Date input -->
<div>
    <label for="birth_date" class="block text-sm font-medium text-gray-700">Data urodzenia</label>
    <input
        type="date"
        id="birth_date"
        x-model="birthDate"
        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
        :class="{ 'border-red-500': errors.birth_date || (age !== null && age < 18) }"
    >
    <p x-show="age !== null && age < 18"
       class="mt-1 text-sm text-red-600">Musisz mieć ukończone 18 lat</p>
    <p x-show="errors.birth_date"
       x-text="errors.birth_date?.[0]"
       class="mt-1 text-sm text-red-600"
       x-transition></p>
</div>
```

### Walidacja Backend (Laravel FormRequest)

**Klasa:** `App\Http\Requests\UpdateProfileRequest`

```php
public function rules(): array
{
    return [
        'name' => ['required', 'string', 'max:255'],
        'birth_date' => ['required', 'date', 'before:-18 years'],
    ];
}

public function messages(): array
{
    return [
        'name.required' => 'Imię jest wymagane.',
        'name.max' => 'Imię nie może być dłuższe niż 255 znaków.',
        'birth_date.required' => 'Data urodzenia jest wymagana.',
        'birth_date.before' => 'Musisz mieć ukończone 18 lat.',
    ];
}
```

**Mapowanie błędów 422:**
- Backend zwraca: `{ "errors": { "name": ["Imię jest wymagane."] } }`
- Frontend przypisuje: `this.errors = data.errors`
- Blade wyświetla: `x-text="errors.name?.[0]"`

---

## 6. Obsługa Błędów i UI States

### Loading State

**Podczas zapisu (saving = true):**
```blade
<button
    type="submit"
    @click="save"
    :disabled="!hasChanges || !isValid || saving"
    class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
>
    <!-- Spinner (visible when saving) -->
    <svg x-show="saving"
         class="animate-spin -ml-1 mr-3 h-5 w-5 text-white"
         fill="none"
         viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
    </svg>

    <span x-text="saving ? 'Zapisywanie...' : 'Zapisz zmiany'"></span>
</button>
```

**Disabled inputs podczas zapisu:**
```blade
<input
    type="text"
    x-model="name"
    :disabled="saving"
>
```

### Error State

**Typy błędów:**

1. **Validation Error (422):**
   - Inline errors pod każdym polem
   - Toast notification: "Popraw błędy w formularzu"

2. **Server Error (500/503):**
   - Toast notification: "Wystąpił błąd. Spróbuj ponownie."

3. **Network Error:**
   - Toast notification: "Błąd połączenia. Sprawdź internet."

**Implementacja toast (przez globalny store):**
```javascript
this.$dispatch('toast', {
    type: 'error',  // 'success' | 'warning' | 'error'
    message: 'Treść komunikatu'
});
```

### Success State

**Po udanym zapisie:**
1. Aktualizacja `originalUser` referencji
2. Reset `hasChanges` (przycisk disabled)
3. Toast notification: "Profil zaktualizowany pomyślnie"
4. Brak przeładowania strony (AJAX)

**Po usunięciu konta:**
1. Toast notification: "Konto zostało usunięte..."
2. Redirect po 2 sekundach: `window.location.href = '/'`

### Empty State
Nie dotyczy - użytkownik zawsze ma dane (wymagane przy rejestracji).

---

## 7. Kroki Implementacji (Checklista)

### Etap 1: Backend (Laravel)

- [ ] **1.1** Utworzenie `ProfileController`
  - Metoda `show()` zwracająca widok z obiektem `$user`

- [ ] **1.2** Dodanie routingu w `routes/web.php`
  - `GET /profile` → `ProfileController@show`
  - Middleware: `auth:sanctum`

- [ ] **1.3** Utworzenie FormRequest: `UpdateProfileRequest`
  - Reguły walidacji: name (required, string, max:255), birth_date (required, date, before:-18 years)
  - Custom messages w języku polskim

- [ ] **1.4** API Endpoint w `routes/api.php` (jeśli jeszcze nie istnieje)
  - `PUT /api/user` → `UserController@update`
  - `DELETE /api/user` → `UserController@destroy`

- [ ] **1.5** Implementacja logiki w `UserController`
  - Metoda `update()`: walidacja przez `UpdateProfileRequest`, zapis, zwrot `UserResource`
  - Metoda `destroy()`: soft delete, anonimizacja, email confirmation, zwrot 204

### Etap 2: Frontend - Struktura Blade

- [ ] **2.1** Utworzenie `resources/views/profile.blade.php`
  - Extend `layouts.app`
  - Section `@section('content')`

- [ ] **2.2** Implementacja struktury HTML
  - Header z tytułem
  - Main card z białym tłem
  - Sekcja read-only (email, zodiac, life path)
  - Sekcja edytowalna (name, birth_date)
  - Sekcja akcji konta (logout, delete)

- [ ] **2.3** Dodanie `x-data` attribute
  - `<div x-data="profileEditor(@json($user))">`

- [ ] **2.4** Integracja modala usuwania konta
  - `<x-modal name="delete-account" ...>` (sprawdzić czy komponent już istnieje)
  - Alpine `x-data="deleteAccountModal"`

### Etap 3: JavaScript - Logika Alpine.js

- [ ] **3.1** Utworzenie `resources/js/components/profileEditor.js`
  - Export `Alpine.data('profileEditor', ...)`
  - Pola stanu: originalUser, name, birthDate, saving, errors
  - Computed: hasChanges, isValid, age
  - Metody: isAtLeast18(), save(), openDeleteModal()

- [ ] **3.2** Utworzenie `resources/js/components/deleteAccountModal.js`
  - Export `Alpine.data('deleteAccountModal', ...)`
  - Pola: confirmationText, deleting
  - Computed: canDelete
  - Metody: confirmDelete(), cancel()

- [ ] **3.3** Rejestracja komponentów w `resources/js/app.js`
  ```javascript
  import './components/profileEditor.js';
  import './components/deleteAccountModal.js';
  ```

- [ ] **3.4** Implementacja API communication
  - Fetch wrapper z CSRF token
  - Error handling (try/catch)
  - Toast notifications przez `$dispatch('toast', ...)`

### Etap 4: Styling - Tailwind CSS

- [ ] **4.1** Stylowanie formularza
  - Input fields: rounded-md, border-gray-300, focus states
  - Error states: border-red-500
  - Labels: text-sm, font-medium, text-gray-700

- [ ] **4.2** Stylowanie przycisków
  - Primary (Save): bg-blue-600, hover:bg-blue-700
  - Danger (Delete): bg-red-600, hover:bg-red-700
  - Disabled states: opacity-50, cursor-not-allowed

- [ ] **4.3** Responsywność
  - Mobile: pełna szerokość inputów
  - Desktop: max-w-3xl container

- [ ] **4.4** Animacje i transitions
  - Inline errors: x-transition (fade in/out)
  - Loading spinner: animate-spin
  - Modal: fade + scale transitions (jeśli nie w komponencie)

### Etap 5: Integracja i Testy

- [ ] **5.1** Test walidacji frontendowej
  - Próba zapisu z pustym imieniem
  - Próba zapisu z datą urodzenia < 18 lat
  - Sprawdzenie disabled state przycisku

- [ ] **5.2** Test komunikacji z API
  - Pomyślny zapis (200) → toast success
  - Błąd walidacji (422) → inline errors
  - Błąd serwera (500) → toast error

- [ ] **5.3** Test usuwania konta
  - Modal otwieranie/zamykanie
  - Walidacja potwierdzenia "USUŃ"
  - Redirect po usunięciu

- [ ] **5.4** Test responsywności
  - Chrome DevTools (375px, 768px, 1024px)
  - Rzeczywiste urządzenia mobilne

- [ ] **5.5** Test dostępności (A11y)
  - Nawigacja klawiaturą (Tab, Enter)
  - Labels powiązane z inputami (for/id)
  - ARIA labels dla screen readers
  - Kontrast kolorów (WCAG AA)

### Etap 6: Dokumentacja i Code Review

- [ ] **6.1** Dodanie komentarzy w kodzie
  - Opis metod Alpine.js (jsdoc)
  - Komentarze w Blade dla złożonych sekcji

- [ ] **6.2** Aktualizacja dokumentacji projektu
  - Dodanie profile view do `ui-plan.md` (jeśli nie było)

- [ ] **6.3** Code review
  - Sprawdzenie zgodności z konwencjami projektu
  - Security audit (CSRF, XSS, SQL injection)

- [ ] **6.4** Git commit
  - Commit message: "feat: implement user profile view with edit and delete account functionality"

---

## 8. Dodatkowe Uwagi Implementacyjne

### Bezpieczeństwo

1. **CSRF Protection:**
   - Wszystkie żądania AJAX muszą zawierać header `X-CSRF-TOKEN`
   - Token pobierany z meta tag: `<meta name="csrf-token" content="{{ csrf_token() }}">`

2. **Walidacja po stronie serwera:**
   - NIGDY nie polegać tylko na walidacji frontendowej
   - Laravel FormRequest jako jedyne źródło prawdy

3. **Rate Limiting:**
   - Rozważyć throttling dla DELETE /api/user (1 request/hour)
   - Standardowy limit dla PUT (60 requests/minute)

### Accessibility (A11y)

1. **Form labels:**
   ```blade
   <label for="name" class="...">Imię</label>
   <input id="name" type="text" x-model="name" aria-describedby="name-error">
   <p id="name-error" x-show="errors.name" role="alert">...</p>
   ```

2. **Modal:**
   - Focus trap (x-trap.noscroll)
   - ESC key zamyka modal
   - aria-labelledby, role="dialog"

3. **Keyboard navigation:**
   - Tab order logiczny
   - Enter submituje formularz
   - Space/Enter aktywuje przyciski

### Performance

1. **Lazy loading:**
   - Komponent deleteAccountModal inicjalizowany tylko gdy modal otwarty (opcjonalne)

2. **Debouncing:**
   - Jeśli walidacja API w przyszłości: debounce 300ms na input events

3. **Caching:**
   - Brak cache dla profilu (zawsze świeże dane)

### Zgodność z istniejącymi wzorcami

1. **Toast notifications:**
   - Używać globalnego store `Alpine.store('toasts')`
   - Dispatch events: `this.$dispatch('toast', { type, message })`

2. **Modal pattern:**
   - Events: `open-modal`, `close-modal`
   - Identyfikator: `name="delete-account"`

3. **API wrapper:**
   - Jeśli istnieje `utils/api.js`, użyć go zamiast raw fetch

---

**Status Dokumentu:** ✅ Gotowy do implementacji
**Data utworzenia:** 2026-01-17
**Wersja:** 1.0
**Autor:** Senior Fullstack Developer (TALL Stack)
