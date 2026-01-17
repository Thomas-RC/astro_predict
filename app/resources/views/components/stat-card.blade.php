{{--
    Stat Card Component

    Reużywalny komponent karty statystyki (overview card).

    @props
    - label (string) - Etykieta metryki (np. "Sesje")
    - value (int) - Wartość liczbowa
    - icon (string) - Typ ikony: 'chart', 'ticket', 'target'
    - color (string) - Kolor akcentu: 'blue', 'purple', 'green', 'amber'
--}}

@props([
    'label',
    'value',
    'icon' => 'chart',
    'color' => 'blue'
])

@php
$colorClasses = [
    'blue' => [
        'gradient' => 'from-blue-500 to-blue-700',
        'shadow' => 'shadow-blue-200',
    ],
    'purple' => [
        'gradient' => 'from-purple-500 to-purple-700',
        'shadow' => 'shadow-purple-200',
    ],
    'green' => [
        'gradient' => 'from-green-500 to-green-700',
        'shadow' => 'shadow-green-200',
    ],
    'amber' => [
        'gradient' => 'from-amber-500 to-amber-600',
        'shadow' => 'shadow-amber-200',
    ],
];

$colors = $colorClasses[$color] ?? $colorClasses['blue'];
@endphp

<div class="bg-white rounded-xl shadow-md hover:shadow-lg transition-shadow p-5 sm:p-6 border border-gray-100">
    <div class="flex items-center justify-between">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-medium text-gray-500 truncate">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl">
                {{ number_format($value, 0, ',', ' ') }}
            </p>
        </div>
        <div class="flex-shrink-0 ml-4">
            <div class="w-12 h-12 sm:w-14 sm:h-14 bg-gradient-to-br {{ $colors['gradient'] }} rounded-xl flex items-center justify-center shadow-lg {{ $colors['shadow'] }}" aria-hidden="true">
                @switch($icon)
                    @case('chart')
                        {{-- Chart/Analytics icon --}}
                        <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                        </svg>
                        @break
                    @case('ticket')
                        {{-- Ticket/Coupon icon --}}
                        <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 6a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 100 4v2a2 2 0 01-2 2H4a2 2 0 01-2-2v-2a2 2 0 100-4V6z"/>
                        </svg>
                        @break
                    @case('target')
                        {{-- Target/Hit icon --}}
                        <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12zm0-2a4 4 0 100-8 4 4 0 000 8zm0-2a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                        </svg>
                        @break
                    @default
                        {{-- Default chart icon --}}
                        <svg class="w-6 h-6 sm:w-7 sm:h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                        </svg>
                @endswitch
            </div>
        </div>
    </div>
</div>
