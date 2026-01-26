@props([
    'basket' => null,
    'strategy' => 'CORE', // CORE, SHADOW, ASTRO
    'class' => ''
])

@php
    // Strategy-specific configuration
    $strategyConfig = [
        'CORE' => [
            'icon' => '<path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>',
            'title' => 'Strategia CORE',
            'color' => 'blue',
            'bgClass' => 'bg-blue-50',
            'borderClass' => 'border-blue-200',
            'textClass' => 'text-blue-700',
            'iconClass' => 'text-blue-600',
            'badgeClass' => 'bg-blue-100 text-blue-800'
        ],
        'SHADOW' => [
            'icon' => '<path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>',
            'title' => 'Strategia SHADOW',
            'color' => 'purple',
            'bgClass' => 'bg-purple-50',
            'borderClass' => 'border-purple-200',
            'textClass' => 'text-purple-700',
            'iconClass' => 'text-purple-600',
            'badgeClass' => 'bg-purple-100 text-purple-800'
        ],
        'ASTRO' => [
            'icon' => '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>',
            'title' => 'Strategia ASTRO',
            'color' => 'amber',
            'bgClass' => 'bg-amber-50',
            'borderClass' => 'border-amber-200',
            'textClass' => 'text-amber-700',
            'iconClass' => 'text-amber-600',
            'badgeClass' => 'bg-amber-100 text-amber-800'
        ]
    ];

    $config = $strategyConfig[$strategy] ?? $strategyConfig['CORE'];

    // Extract basket data
    $coupons = $basket['coupons'] ?? [];
    $totalCost = $basket['total_cost'] ?? 0;
    $confidence = $basket['confidence'] ?? null;
    $explanation = $basket['explanation'] ?? null;
@endphp

<div
    x-data="{ expanded: false }"
    class="bg-white rounded-xl shadow-md border {{ $config['borderClass'] }} overflow-hidden transition-shadow duration-200 hover:shadow-lg {{ $class }}"
    data-testid="basket-card"
    data-strategy="{{ strtolower($strategy) }}"
    role="article"
    aria-labelledby="basket-{{ strtolower($strategy) }}-title"
>
    {{-- Header --}}
    <div class="p-6 {{ $config['bgClass'] }}">
        <div class="flex items-start justify-between gap-4">
            {{-- Icon & Title --}}
            <div class="flex items-center gap-3">
                <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-white shadow-sm flex items-center justify-center">
                    <svg class="w-6 h-6 {{ $config['iconClass'] }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        {!! $config['icon'] !!}
                    </svg>
                </div>
                <div>
                    <h3 id="basket-{{ strtolower($strategy) }}-title" class="font-bold text-lg {{ $config['textClass'] }}">
                        {{ $config['title'] }}
                    </h3>
                    <p class="text-sm text-gray-600 mt-0.5">
                        {{ count($coupons) }} {{ count($coupons) === 1 ? 'kupon' : (count($coupons) < 5 ? 'kupony' : 'kuponów') }}
                        &middot; {{ number_format($totalCost, 2) }} zł
                    </p>
                </div>
            </div>

            {{-- Confidence Badge --}}
            @if($confidence)
                <div class="flex-shrink-0">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $config['badgeClass'] }}">
                        {{ $confidence }}% pewności
                    </span>
                </div>
            @endif
        </div>
    </div>

    {{-- Coupons --}}
    <div class="p-6 space-y-4">
        @forelse($coupons as $index => $coupon)
            <div class="flex items-start gap-3 pb-4 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                {{-- Coupon Number --}}
                <div class="flex-shrink-0 w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center">
                    <span class="text-xs font-bold text-gray-600">{{ $index + 1 }}</span>
                </div>

                {{-- Numbers --}}
                <div class="flex-1">
                    <div class="flex flex-wrap gap-2">
                        @foreach($coupon['numbers'] ?? [] as $number)
                            <x-number-ball
                                :number="$number"
                                status="neutral"
                                size="md"
                            />
                        @endforeach
                    </div>

                    {{-- Coupon Cost --}}
                    @if(isset($coupon['cost']))
                        <p class="text-xs text-gray-500 mt-2">
                            Koszt: {{ number_format($coupon['cost'], 2) }} zł
                        </p>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center py-8 text-gray-400">
                <svg class="w-12 h-12 mx-auto mb-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <p class="text-sm">Brak kuponów w tym koszyku</p>
            </div>
        @endforelse
    </div>

    {{-- Explanation Section (collapsible) --}}
    @if($explanation)
        <div class="border-t border-gray-100">
            <button
                @click="expanded = !expanded"
                type="button"
                class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-gray-50 transition-colors"
                :aria-expanded="expanded.toString()"
                aria-controls="explanation-{{ strtolower($strategy) }}"
            >
                <span class="font-medium text-gray-700 text-sm">
                    Dlaczego te liczby?
                </span>
                <svg
                    class="w-5 h-5 text-gray-400 transition-transform duration-200"
                    :class="{ 'rotate-180': expanded }"
                    fill="currentColor"
                    viewBox="0 0 20 20"
                    aria-hidden="true"
                >
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
            </button>

            <div
                x-show="expanded"
                x-collapse
                id="explanation-{{ strtolower($strategy) }}"
                class="px-6 pb-6"
            >
                <div class="bg-gray-50 rounded-lg p-4 text-sm text-gray-700 leading-relaxed">
                    {{ $explanation }}
                </div>
            </div>
        </div>
    @endif
</div>
