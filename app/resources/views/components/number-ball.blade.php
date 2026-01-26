@props([
    'number' => null,
    'status' => 'neutral', // neutral, hit, lost
    'size' => 'md' // sm, md, lg
])

@php
    // Validate number range
    $validNumber = is_numeric($number) && $number >= 1 && $number <= 80 ? (int)$number : null;

    // Size classes
    $sizeClasses = [
        'sm' => 'w-8 h-8 text-xs',
        'md' => 'w-10 h-10 text-sm',
        'lg' => 'w-12 h-12 text-base'
    ];

    // Status classes
    $statusClasses = [
        'neutral' => 'bg-gray-200 text-gray-700 border-gray-300',
        'hit' => 'bg-green-500 text-white border-green-600',
        'lost' => 'bg-red-100 text-red-600 border-red-300'
    ];

    // Icon sizes
    $iconSizes = [
        'sm' => 'w-3 h-3',
        'md' => 'w-4 h-4',
        'lg' => 'w-5 h-5'
    ];

    $sizeClass = $sizeClasses[$size] ?? $sizeClasses['md'];
    $statusClass = $statusClasses[$status] ?? $statusClasses['neutral'];
    $iconSize = $iconSizes[$size] ?? $iconSizes['md'];
@endphp

<div
    class="number-ball relative inline-flex items-center justify-center rounded-full border-2 font-semibold {{ $sizeClass }} {{ $statusClass }} transition-all duration-200"
    data-testid="number-ball"
    data-number="{{ $validNumber }}"
    data-status="{{ $status }}"
    role="img"
    aria-label="Liczba {{ $validNumber ?? 'nieznana' }}{{ $status === 'hit' ? ', trafiona' : ($status === 'lost' ? ', nietrafiona' : '') }}"
>
    @if($validNumber)
        {{-- Number display --}}
        <span class="{{ $status === 'hit' ? 'relative z-10' : '' }}">{{ $validNumber }}</span>

        {{-- Hit checkmark overlay --}}
        @if($status === 'hit')
            <svg class="absolute {{ $iconSize }} opacity-90" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
            </svg>
        @endif
    @else
        {{-- Invalid number placeholder --}}
        <span class="text-gray-400">?</span>
    @endif
</div>
