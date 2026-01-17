@php
$dotConfig = [
    'core' => 'blue',
    'shadow' => 'purple',
    'astro' => 'amber',
];
@endphp

{{-- Navigation Dots --}}
<div class="flex justify-center gap-2 mb-4 sticky top-0 bg-gray-50 py-3 z-10">
    @foreach($dotConfig as $key => $color)
        <button
            @click="scrollToBasket('{{ $key }}')"
            :class="activeBasketIndex === {{ $loop->index }}
                ? 'bg-{{ $color }}-600 w-8'
                : 'bg-gray-300 w-2'"
            class="h-2 rounded-full transition-all duration-300"
            :aria-label="'Przejdź do koszyka {{ strtoupper($key) }}'"
        ></button>
    @endforeach
</div>

{{-- Strategy Labels --}}
<div class="flex justify-center gap-4 mb-4 text-xs font-medium text-gray-500">
    @foreach($dotConfig as $key => $color)
        <span
            :class="activeBasketIndex === {{ $loop->index }} ? 'text-{{ $color }}-600' : 'text-gray-400'"
            class="transition-colors"
        >
            {{ strtoupper($key) }}
        </span>
    @endforeach
</div>

{{-- Stacked Cards --}}
<div class="space-y-6" x-init="setupScrollTracking()">
    @foreach(['core', 'shadow', 'astro'] as $index => $strategy)
        <div
            id="basket-{{ $strategy }}"
            data-basket-index="{{ $index }}"
        >
            <x-basket-card-readonly
                :strategy="$strategy"
                :coupons="$baskets[$strategy]"
                :draw-result="$drawResult"
            />
        </div>
    @endforeach
</div>
