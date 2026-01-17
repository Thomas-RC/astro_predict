# Plan Implementacji Widoku: Szczegóły Sesji

## 1. Przegląd

Widok **Szczegóły Sesji** (`history/show.blade.php`) prezentuje pełną informację o pojedynczej sesji predykcji użytkownika, w tym:
- Metadane sesji (data, budżet, opis snu, data docelowego losowania)
- Wszystkie wygenerowane kupony pogrupowane według strategii (CORE, SHADOW, ASTRO)
- Status weryfikacji każdego kuponu (pending, lost, hit_3, hit_4, hit_5)
- Wynik losowania (jeśli sesja została zweryfikowana)
- Możliwość usunięcia sesji

**Rola w architekturze hybrydowej:**
- **Blade SSR**: Renderuje pełną strukturę danych sesji z bazy (eager loading relacji)
- **Alpine.js**: Zarządza interaktywnością UI (tabs, collapsibles, modal usuwania)
- **API Integration**: DELETE endpoint do usuwania sesji

---

## 2. Routing i Kontroler (Laravel)

### Route
```php
// routes/web.php
Route::middleware(['auth', 'verified.birthdate'])->group(function () {
    Route::get('/history/{session}', [SessionHistoryController::class, 'show'])
        ->name('history.show');
});
```

**Middleware:**
- `auth` - wymagane zalogowanie
- `verified.birthdate` - upewnienie, że profil jest kompletny

**Route Model Binding:** Laravel automatycznie wstrzykuje `PredictionSession $session`

### Controller

**Klasa:** `App\Http\Controllers\SessionHistoryController`

**Metoda:** `show(PredictionSession $session)`

```php
public function show(PredictionSession $session)
{
    // Authorization check
    $this->authorize('view', $session);

    // Eager load relationships
    $session->load([
        'coupons' => function ($query) {
            $query->orderBy('strategy')->orderBy('id');
        },
        'targetDraw',
    ]);

    // Group coupons by strategy
    $baskets = [
        'core' => $session->coupons->where('strategy', 'core'),
        'shadow' => $session->coupons->where('strategy', 'shadow'),
        'astro' => $session->coupons->where('strategy', 'astro'),
    ];

    // Get draw result if verified
    $drawResult = $session->targetDraw
        ? $session->targetDraw->numbers
        : null;

    return view('history.show', [
        'session' => $session,
        'baskets' => $baskets,
        'drawResult' => $drawResult,
    ]);
}
```

### Policy

**Klasa:** `App\Policies\PredictionSessionPolicy`

```php
public function view(User $user, PredictionSession $session): bool
{
    return $session->user_id === $user->id;
}
```

### View
**Ścieżka:** `resources/views/history/show.blade.php`

---

## 3. Struktura Komponentów (Blade & Alpine)

```
layouts.app (Blade)
└── history/show.blade.php
    ├── x-session-header (Blade, Static)
    │   ├── Date, Budget, Dream Text
    │   └── Action: Delete Button (triggers Alpine modal)
    │
    ├── x-draw-result (Blade, Static, Conditional)
    │   └── Numbers from lottery draw
    │
    ├── sessionDetail (Alpine x-data)
    │   ├── Desktop: Tab Navigation (Alpine @click)
    │   │   └── Tab Content (Alpine x-show)
    │   │       └── x-basket-card (per strategy)
    │   │           ├── Coupons List (Blade loop)
    │   │           │   └── x-number-ball (per number, with status)
    │   │           └── Explanation (Alpine x-collapse)
    │   │
    │   └── Mobile: Stacked Cards (Alpine Intersection Observer)
    │       ├── Navigation Dots (Alpine activeBasketIndex)
    │       └── x-basket-card (3x, scrollable)
    │
    └── x-modal (Alpine, Delete Confirmation)
        ├── Confirmation Text
        ├── Cancel Button (Alpine @click="close")
        └── Confirm Button (Alpine @click="confirmDelete")
```

---

## 4. Szczegóły Implementacji Komponentów

### A. Widoki i Komponenty Blade

#### **history/show.blade.php**
- **Ścieżka:** `resources/views/history/show.blade.php`
- **Layout:** `@extends('layouts.app')`
- **Props/Zmienne:**
  - `$session` (PredictionSession model)
  - `$baskets` (array: ['core' => Collection, 'shadow' => Collection, 'astro' => Collection])
  - `$drawResult` (array|null: [12, 23, 45, 67, 78])
- **Rola:** Główny kontener widoku szczegółów sesji. Wstrzykuje initial state dla Alpine.js i renderuje komponenty UI.

**Szkielet:**
```blade
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    {{-- Header Section --}}
    <x-session-header
        :session="$session"
        :draw-result="$drawResult"
    />

    {{-- Draw Result (if verified) --}}
    @if($drawResult)
        <x-draw-result
            :numbers="$drawResult"
            :date="$session->target_draw_date"
            :slot="$session->target_time_slot"
        />
    @endif

    {{-- Baskets Section --}}
    <div x-data="sessionDetail(@json($session), @json($baskets))"
         class="mt-8">

        {{-- Desktop: Tabs --}}
        <div class="hidden md:block">
            @include('history.partials.desktop-tabs')
        </div>

        {{-- Mobile: Stacked Cards --}}
        <div class="md:hidden">
            @include('history.partials.mobile-cards')
        </div>

        {{-- Delete Modal --}}
        <x-modal name="delete-session" title="Potwierdź usunięcie" max-width="md">
            <p class="text-gray-700">
                Czy na pewno chcesz usunąć tę sesję?
                Wszystkie powiązane kupony zostaną usunięte.
                <strong>Tej operacji nie można cofnąć.</strong>
            </p>

            <x-slot:footer>
                <button @click="$dispatch('close-modal', 'delete-session')"
                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                    Anuluj
                </button>
                <button @click="confirmDelete()"
                        :disabled="deleting"
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-50">
                    <span x-show="!deleting">Usuń sesję</span>
                    <span x-show="deleting" class="flex items-center">
                        <svg class="animate-spin h-4 w-4 mr-2" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Usuwanie...
                    </span>
                </button>
            </x-slot:footer>
        </x-modal>
    </div>
</div>
@endsection
```

---

#### **x-session-header**
- **Ścieżka:** `resources/views/components/session-header.blade.php`
- **Props:**
  - `session` (PredictionSession)
  - `drawResult` (array|null)
- **Rola:** Wyświetla metadane sesji i przycisk akcji (Usuń).

**Implementacja:**
```blade
@props(['session', 'drawResult'])

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
        {{-- Left: Metadata --}}
        <div class="space-y-2">
            <h1 class="text-2xl font-bold text-gray-900">
                Sesja z {{ $session->created_at->format('d.m.Y H:i') }}
            </h1>

            <div class="flex flex-wrap gap-4 text-sm text-gray-600">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"/>
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z"/>
                    </svg>
                    <span>Budżet: <strong>{{ number_format($session->budget, 2) }} PLN</strong></span>
                </div>

                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"/>
                    </svg>
                    <span>
                        Losowanie:
                        <strong>{{ \Carbon\Carbon::parse($session->target_draw_date)->format('d.m.Y') }}</strong>
                        ({{ $session->target_time_slot === 'afternoon' ? '14:00' : '22:00' }})
                    </span>
                </div>

                <div class="flex items-center space-x-2">
                    @php
                        $statusConfig = [
                            'pending' => ['label' => 'Oczekujące', 'color' => 'gray'],
                            'verified' => ['label' => 'Zweryfikowane', 'color' => 'green'],
                        ];
                        $status = $drawResult ? 'verified' : 'pending';
                        $config = $statusConfig[$status];
                    @endphp
                    <span class="px-2 py-1 bg-{{ $config['color'] }}-100 text-{{ $config['color'] }}-700 rounded text-xs font-medium">
                        {{ $config['label'] }}
                    </span>
                </div>
            </div>

            @if($session->dream_text)
                <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600 font-medium mb-1">Opis snu:</p>
                    <p class="text-gray-800 italic">"{{ $session->dream_text }}"</p>
                </div>
            @endif
        </div>

        {{-- Right: Actions --}}
        <div class="mt-4 md:mt-0">
            <button @click="$dispatch('open-modal', 'delete-session')"
                    class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                <svg class="w-5 h-5 inline-block mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z"/>
                </svg>
                Usuń sesję
            </button>
        </div>
    </div>
</div>
```

---

#### **x-draw-result**
- **Ścieżka:** `resources/views/components/draw-result.blade.php`
- **Props:**
  - `numbers` (array: [12, 23, 45, 67, 78])
  - `date` (string: "2024-01-16")
  - `slot` (string: "afternoon" | "evening")
- **Rola:** Prezentuje wynik losowania w czytelnej formie (conditional - tylko jeśli sesja zweryfikowana).

**Implementacja:**
```blade
@props(['numbers', 'date', 'slot'])

<div class="bg-gradient-to-r from-blue-50 to-purple-50 rounded-lg shadow-md p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-900">Wynik Losowania</h2>
        <span class="text-sm text-gray-600">
            {{ \Carbon\Carbon::parse($date)->format('d.m.Y') }} • {{ $slot === 'afternoon' ? '14:00' : '22:00' }}
        </span>
    </div>

    <div class="flex flex-wrap gap-3 justify-center md:justify-start">
        @foreach($numbers as $number)
            <x-number-ball :number="$number" status="neutral" size="lg" />
        @endforeach
    </div>
</div>
```

---

#### **history/partials/desktop-tabs.blade.php**
- **Ścieżka:** `resources/views/history/partials/desktop-tabs.blade.php`
- **Rola:** Tab navigation dla desktop (horizontal layout).

**Implementacja:**
```blade
{{-- Tab Navigation --}}
<div class="border-b border-gray-200">
    <nav class="flex space-x-8">
        @foreach(['core' => ['name' => 'CORE', 'icon' => '🎯', 'color' => 'blue'],
                  'shadow' => ['name' => 'SHADOW', 'icon' => '🌙', 'color' => 'purple'],
                  'astro' => ['name' => 'ASTRO', 'icon' => '✨', 'color' => 'amber']] as $key => $config)
            <button @click="activeTab = '{{ $key }}'"
                    :class="activeTab === '{{ $key }}' ? 'border-{{ $config['color'] }}-600 text-{{ $config['color'] }}-600' : 'border-transparent text-gray-500'"
                    class="py-4 px-1 border-b-2 font-medium text-sm whitespace-nowrap">
                <span class="flex items-center space-x-2">
                    <span>{{ $config['icon'] }} {{ $config['name'] }}</span>
                    <span class="text-xs opacity-75">
                        • {{ $baskets[$key]->count() }} {{ Str::plural('kupon', $baskets[$key]->count()) }}
                    </span>
                </span>
            </button>
        @endforeach
    </nav>
</div>

{{-- Tab Content --}}
<div class="mt-6">
    @foreach(['core', 'shadow', 'astro'] as $strategy)
        <div x-show="activeTab === '{{ $strategy }}'" style="display: none;">
            <x-basket-card-readonly
                :strategy="$strategy"
                :coupons="$baskets[$strategy]"
                :draw-result="$drawResult"
            />
        </div>
    @endforeach
</div>
```

---

#### **history/partials/mobile-cards.blade.php**
- **Ścieżka:** `resources/views/history/partials/mobile-cards.blade.php`
- **Rola:** Stacked cards dla mobile z navigation dots.

**Implementacja:**
```blade
{{-- Navigation Dots --}}
<div class="flex justify-center gap-2 mb-4 sticky top-0 bg-gray-50 py-3 z-10">
    @foreach(['core' => 'blue', 'shadow' => 'purple', 'astro' => 'amber'] as $key => $color)
        <button @click="scrollToBasket('{{ $key }}')"
                :class="activeBasketIndex === {{ $loop->index }} ? 'bg-{{ $color }}-600 w-8' : 'bg-gray-300 w-2'"
                class="h-2 rounded-full transition-all"></button>
    @endforeach
</div>

{{-- Stacked Cards --}}
<div class="space-y-6">
    @foreach(['core', 'shadow', 'astro'] as $strategy)
        <div id="basket-{{ $strategy }}">
            <x-basket-card-readonly
                :strategy="$strategy"
                :coupons="$baskets[$strategy]"
                :draw-result="$drawResult"
            />
        </div>
    @endforeach
</div>
```

---

#### **x-basket-card-readonly**
- **Ścieżka:** `resources/views/components/basket-card-readonly.blade.php`
- **Props:**
  - `strategy` (string: 'core'|'shadow'|'astro')
  - `coupons` (Collection of Coupon models)
  - `drawResult` (array|null: wynik losowania)
- **Rola:** Wyświetla kupony koszyka w trybie read-only z kolorowaniem według statusów.

**Implementacja:**
```blade
@props(['strategy', 'coupons', 'drawResult'])

@php
$strategyConfig = [
    'core' => [
        'name' => 'CORE',
        'color' => 'blue',
        'icon' => '🎯',
        'borderClass' => 'border-l-blue-600'
    ],
    'shadow' => [
        'name' => 'SHADOW',
        'color' => 'purple',
        'icon' => '🌙',
        'borderClass' => 'border-l-purple-600'
    ],
    'astro' => [
        'name' => 'ASTRO',
        'color' => 'amber',
        'icon' => '✨',
        'borderClass' => 'border-l-amber-500'
    ]
];

$config = $strategyConfig[$strategy];
@endphp

<div class="bg-white rounded-lg shadow-md border-l-4 {{ $config['borderClass'] }} p-6">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center space-x-2">
            <span class="text-2xl">{{ $config['icon'] }}</span>
            <h3 class="text-lg font-bold text-gray-900">{{ $config['name'] }}</h3>
        </div>
        <span class="px-2 py-1 bg-gray-100 text-gray-700 rounded text-sm font-medium">
            {{ $coupons->count() }} {{ Str::plural('kupon', $coupons->count()) }}
        </span>
    </div>

    {{-- Coupons --}}
    <div class="space-y-4">
        @forelse($coupons as $coupon)
            <div class="border border-gray-200 rounded-lg p-4">
                {{-- Numbers --}}
                <div class="flex flex-wrap gap-2 mb-2">
                    @foreach($coupon->numbers as $number)
                        @php
                            $status = 'neutral';
                            if ($drawResult && $coupon->status !== 'pending') {
                                $status = in_array($number, $drawResult) ? 'hit' : 'lost';
                            }
                        @endphp
                        <x-number-ball :number="$number" :status="$status" size="md" />
                    @endforeach
                </div>

                {{-- Metadata --}}
                <div class="flex items-center justify-between text-sm">
                    {{-- Status Badge --}}
                    <div>
                        @php
                            $statusConfig = [
                                'pending' => ['label' => 'Oczekujące', 'color' => 'gray'],
                                'lost' => ['label' => 'Brak trafień', 'color' => 'red'],
                                'hit_3' => ['label' => '3/5 Trafień', 'color' => 'yellow'],
                                'hit_4' => ['label' => '4/5 Trafień', 'color' => 'orange'],
                                'hit_5' => ['label' => '5/5 Trafień! 🎉', 'color' => 'green'],
                            ];
                            $statusCfg = $statusConfig[$coupon->status] ?? $statusConfig['pending'];
                        @endphp
                        <span class="px-2 py-1 bg-{{ $statusCfg['color'] }}-100 text-{{ $statusCfg['color'] }}-700 rounded text-xs font-medium">
                            {{ $statusCfg['label'] }}
                        </span>
                    </div>

                    {{-- Confidence (CORE only) --}}
                    @if($strategy === 'core' && $coupon->ml_confidence)
                        <div class="text-gray-600">
                            <span>Confidence:</span>
                            <span class="font-semibold text-{{ $config['color'] }}-600">
                                {{ number_format($coupon->ml_confidence * 100, 1) }}%
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Verified At --}}
                @if($coupon->verified_at)
                    <div class="mt-2 text-xs text-gray-500">
                        Zweryfikowano: {{ $coupon->verified_at->format('d.m.Y H:i') }}
                    </div>
                @endif
            </div>
        @empty
            <p class="text-gray-500 text-center py-4">Brak kuponów w tym koszyku.</p>
        @endforelse
    </div>

    {{-- Collapsible Explanation --}}
    @if($coupons->isNotEmpty() && $coupons->first()->explanation)
        <div x-data="{ expanded: false }" class="mt-4">
            <button @click="expanded = !expanded"
                    class="flex items-center justify-between w-full text-left text-sm font-medium text-gray-700 hover:text-gray-900">
                <span>Dlaczego te liczby?</span>
                <svg :class="{ 'rotate-180': expanded }"
                     class="w-5 h-5 transition-transform"
                     fill="currentColor"
                     viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/>
                </svg>
            </button>

            <div x-show="expanded"
                 x-collapse
                 class="mt-2 text-sm text-gray-600">
                {{ $coupons->first()->explanation }}
            </div>
        </div>
    @endif
</div>
```

---

### B. Komponenty Alpine.js (Logic)

#### **sessionDetail**
**Plik:** `resources/js/components/sessionDetail.js` (lub inline w Blade)

**Struktura Danych (`x-data`):**
```javascript
Alpine.data('sessionDetail', (session, baskets) => ({
    // Props (injected via @json)
    session: session,
    baskets: baskets,

    // UI State
    activeTab: 'core', // Desktop tabs
    activeBasketIndex: 0, // Mobile scroll tracking
    deleting: false, // Delete modal state

    init() {
        // Setup Intersection Observer for mobile scroll tracking
        if (window.innerWidth < 768) {
            this.setupScrollTracking();
        }
    },

    // Desktop: Tab Navigation
    switchTab(tab) {
        this.activeTab = tab;
    },

    // Mobile: Scroll to Basket
    scrollToBasket(strategy) {
        const index = ['core', 'shadow', 'astro'].indexOf(strategy);
        this.activeBasketIndex = index;

        const element = document.getElementById(`basket-${strategy}`);
        if (element) {
            element.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    },

    // Mobile: Intersection Observer
    setupScrollTracking() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const strategy = entry.target.id.replace('basket-', '');
                    const index = ['core', 'shadow', 'astro'].indexOf(strategy);
                    this.activeBasketIndex = index;
                }
            });
        }, { threshold: 0.5 });

        document.querySelectorAll('[id^="basket-"]').forEach(el => {
            observer.observe(el);
        });
    },

    // Delete Session
    async confirmDelete() {
        if (this.deleting) return;

        this.deleting = true;

        try {
            const response = await fetch(`/api/sessions/${this.session.id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                // Success toast
                this.$dispatch('toast', {
                    type: 'success',
                    message: 'Sesja została usunięta'
                });

                // Close modal
                this.$dispatch('close-modal', 'delete-session');

                // Redirect after 1.5s
                setTimeout(() => {
                    window.location.href = '/history';
                }, 1500);
            } else {
                const data = await response.json();
                throw new Error(data.message || 'Nie udało się usunąć sesji');
            }
        } catch (error) {
            // Error toast
            this.$dispatch('toast', {
                type: 'error',
                message: error.message
            });
        } finally {
            this.deleting = false;
        }
    }
}))
```

**Użycie w Blade:**
```blade
<div x-data="sessionDetail(@json($session), @json($baskets))">
    <!-- ... -->
</div>
```

**Alternatywa (inline):**
```blade
<div x-data="{
    session: @json($session),
    baskets: @json($baskets),
    activeTab: 'core',
    activeBasketIndex: 0,
    deleting: false,

    // ... methods here
}">
```

---

## 5. Przepływ Danych i Walidacja

### Initial State
**Dane wstrzykiwane przez `@json()`:**

1. **`$session`** - Model PredictionSession z relacjami:
   ```json
   {
       "id": 123,
       "user_id": 1,
       "dream_text": "Śniłem o lataniu...",
       "budget": 50.00,
       "target_draw_date": "2024-01-16",
       "target_time_slot": "evening",
       "created_at": "2024-01-15T14:30:00Z"
   }
   ```

2. **`$baskets`** - Array of Collections:
   ```json
   {
       "core": [
           {
               "id": 456,
               "numbers": [12, 23, 45, 67, 78],
               "status": "hit_3",
               "ml_confidence": 0.7823,
               "verified_at": "2024-01-16T22:15:00Z",
               "explanation": "..."
           }
       ],
       "shadow": [...],
       "astro": [...]
   }
   ```

3. **`$drawResult`** - Array|null:
   ```json
   [12, 23, 33, 67, 80]
   ```

### Walidacja Frontend
**Brak walidacji formularzy** - widok read-only.

### Walidacja Backend
**Ownership Authorization:**
```php
// SessionHistoryController@show
$this->authorize('view', $session);

// PredictionSessionPolicy@view
public function view(User $user, PredictionSession $session): bool
{
    return $session->user_id === $user->id;
}
```

**Odpowiedzi błędów:**
- **404**: Sesja nie istnieje lub należy do innego użytkownika
- **401**: Wymagane zalogowanie (middleware `auth`)
- **403**: Brak uprawnień (Policy)

---

## 6. Obsługa Błędów i UI States

### Loading State

**Scenariusz:** Usuwanie sesji (AJAX DELETE)

**UI:**
```blade
<button @click="confirmDelete()"
        :disabled="deleting"
        class="px-4 py-2 bg-red-600 text-white rounded-lg disabled:opacity-50">
    <span x-show="!deleting">Usuń sesję</span>
    <span x-show="deleting" class="flex items-center">
        <svg class="animate-spin h-4 w-4 mr-2" viewBox="0 0 24 24">
            <!-- spinner icon -->
        </svg>
        Usuwanie...
    </span>
</button>
```

### Error States

**Scenariusze:**

1. **Błąd DELETE (403/404/500):**
   - Toast notification (czerwony)
   - Komunikat: błąd z API lub "Nie udało się usunąć sesji"
   - Modal pozostaje otwarty

2. **Network Error:**
   - Toast notification (czerwony)
   - Komunikat: "Błąd połączenia. Sprawdź internet i spróbuj ponownie."

**Implementacja:**
```javascript
catch (error) {
    this.$dispatch('toast', {
        type: 'error',
        message: error.message
    });
}
```

### Success State

**Scenariusz:** Pomyślne usunięcie sesji

**UI Flow:**
1. Toast notification (zielony): "Sesja została usunięta"
2. Modal zamykany automatycznie
3. Redirect do `/history` po 1.5s

**Implementacja:**
```javascript
this.$dispatch('toast', {
    type: 'success',
    message: 'Sesja została usunięta'
});

this.$dispatch('close-modal', 'delete-session');

setTimeout(() => {
    window.location.href = '/history';
}, 1500);
```

### Empty State

**Scenariusz:** Brak kuponów w koszyku (edge case - nie powinno wystąpić)

**UI:**
```blade
@forelse($coupons as $coupon)
    <!-- coupon card -->
@empty
    <p class="text-gray-500 text-center py-4">Brak kuponów w tym koszyku.</p>
@endforelse
```

---

## 7. Kroki Implementacji (Checklista)

### Faza 1: Backend (Routes, Controller, Policy)
- [ ] **1.1** Utworzenie `SessionHistoryController@show` method
- [ ] **1.2** Dodanie route w `web.php`: `GET /history/{session}`
- [ ] **1.3** Implementacja `PredictionSessionPolicy@view`
- [ ] **1.4** Eager loading relacji (coupons, targetDraw)
- [ ] **1.5** Przygotowanie struktury danych `$baskets` (groupBy strategy)
- [ ] **1.6** Test autoryzacji (policy test)

### Faza 2: Blade Components (Static Structure)
- [ ] **2.1** Utworzenie `resources/views/history/show.blade.php`
- [ ] **2.2** Implementacja `x-session-header` component
- [ ] **2.3** Implementacja `x-draw-result` component
- [ ] **2.4** Implementacja `x-basket-card-readonly` component
- [ ] **2.5** Utworzenie partials:
  - [ ] `history/partials/desktop-tabs.blade.php`
  - [ ] `history/partials/mobile-cards.blade.php`

### Faza 3: Alpine.js Logic (Interactivity)
- [ ] **3.1** Implementacja `sessionDetail` Alpine component
  - [ ] Tab navigation (desktop)
  - [ ] Scroll tracking (mobile, Intersection Observer)
  - [ ] Delete confirmation flow
- [ ] **3.2** Reuse `x-modal` component (już istniejący)
- [ ] **3.3** Integracja z Toast Store (globalny)

### Faza 4: API Integration
- [ ] **4.1** Test `DELETE /api/sessions/{id}` endpoint
- [ ] **4.2** Obsługa odpowiedzi (success: 204, error: 404/403)
- [ ] **4.3** Toast notifications dla success/error
- [ ] **4.4** Redirect po usunięciu sesji

### Faza 5: Styling (Tailwind CSS)
- [ ] **5.1** Responsywność (mobile-first approach)
  - [ ] Desktop: tabs horizontal
  - [ ] Mobile: stacked cards + dots navigation
- [ ] **5.2** Kolorowanie statusów kuponów (badges)
- [ ] **5.3** Number balls z kolorowaniem (hit/lost/neutral)
- [ ] **5.4** Modal styling (delete confirmation)
- [ ] **5.5** Transitions i animacje (smooth scroll, x-collapse)

### Faza 6: Testing & Optimization
- [ ] **6.1** Test ownership check (policy)
- [ ] **6.2** Test delete flow (AJAX + redirect)
- [ ] **6.3** Test responsywności (Chrome DevTools)
- [ ] **6.4** Test Intersection Observer (mobile scroll tracking)
- [ ] **6.5** Accessibility audit (keyboard navigation, ARIA labels)
- [ ] **6.6** Performance check (eager loading, N+1 queries)

### Faza 7: Edge Cases
- [ ] **7.1** Brak kuponów w koszyku (empty state)
- [ ] **7.2** Sesja pending (brak wyniku losowania)
- [ ] **7.3** Network error podczas DELETE
- [ ] **7.4** Unauthorized access (401/403 handling)

---

## 8. Zależności od innych komponentów

### Istniejące Komponenty (Reuse)
1. **`x-number-ball`** - wyświetlanie liczb z statusami
2. **`x-modal`** - modal potwierdzenia usunięcia
3. **`x-toast-container`** - globalne notyfikacje
4. **`Alpine.store('toasts')`** - globalny store toastów

### Nowe Komponenty
1. **`x-session-header`** - metadane sesji + akcje
2. **`x-draw-result`** - wynik losowania (conditional)
3. **`x-basket-card-readonly`** - wersja read-only basket-card

---

## 9. Przykładowe URL i Nawigacja

**Route:**
```
GET /history/{id}
```

**Przykład:**
```
https://example.com/history/123
```

**Breadcrumbs:**
```
Home > Historia > Sesja z 15.01.2024 14:30
```

**Linki wychodzące:**
- `<< Powrót do historii` → `/history`
- `Usuń sesję` → Modal → DELETE → Redirect `/history`

---

**Status Dokumentu:** ✅ Kompletny - Gotowy do implementacji
**Data Utworzenia:** 2026-01-17
**Wersja:** 1.0
**Autor:** Senior Fullstack Developer (TALL Stack)
