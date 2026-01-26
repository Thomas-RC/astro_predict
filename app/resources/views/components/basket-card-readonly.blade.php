@props(['strategy', 'coupons', 'drawResult'])

@php
$strategyConfig = [
    'core' => [
        'name' => 'CORE',
        'color' => 'blue',
        'icon' => '<path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>',
        'bgClass' => 'bg-blue-50',
        'borderClass' => 'border-l-blue-600',
        'textClass' => 'text-blue-700',
        'iconClass' => 'text-blue-600',
    ],
    'shadow' => [
        'name' => 'SHADOW',
        'color' => 'purple',
        'icon' => '<path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>',
        'bgClass' => 'bg-purple-50',
        'borderClass' => 'border-l-purple-600',
        'textClass' => 'text-purple-700',
        'iconClass' => 'text-purple-600',
    ],
    'astro' => [
        'name' => 'ASTRO',
        'color' => 'amber',
        'icon' => '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>',
        'bgClass' => 'bg-amber-50',
        'borderClass' => 'border-l-amber-500',
        'textClass' => 'text-amber-700',
        'iconClass' => 'text-amber-600',
    ]
];

$config = $strategyConfig[$strategy] ?? $strategyConfig['core'];

// Status configuration for badges
$statusConfig = [
    'pending' => ['label' => 'Oczekujące', 'bgClass' => 'bg-gray-100', 'textClass' => 'text-gray-700'],
    'lost' => ['label' => 'Brak trafień', 'bgClass' => 'bg-red-100', 'textClass' => 'text-red-700'],
    'hit_3' => ['label' => '3/5 Trafień', 'bgClass' => 'bg-yellow-100', 'textClass' => 'text-yellow-700'],
    'hit_4' => ['label' => '4/5 Trafień', 'bgClass' => 'bg-orange-100', 'textClass' => 'text-orange-700'],
    'hit_5' => ['label' => '5/5 Trafień!', 'bgClass' => 'bg-green-100', 'textClass' => 'text-green-700'],
];

// Get first coupon's explanation if exists
$explanation = $coupons->isNotEmpty() ? $coupons->first()->explanation : null;
@endphp

<div class="bg-white rounded-lg shadow-md border-l-4 {{ $config['borderClass'] }} overflow-hidden"
     data-testid="basket-card-readonly"
     data-strategy="{{ $strategy }}">
    {{-- Header --}}
    <div class="p-6 {{ $config['bgClass'] }}">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-white shadow-sm flex items-center justify-center">
                    <svg class="w-6 h-6 {{ $config['iconClass'] }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        {!! $config['icon'] !!}
                    </svg>
                </div>
                <h3 class="text-lg font-bold {{ $config['textClass'] }}">{{ $config['name'] }}</h3>
            </div>
            <span class="px-3 py-1 bg-white/80 text-gray-700 rounded-full text-sm font-medium shadow-sm">
                {{ $coupons->count() }} {{ $coupons->count() === 1 ? 'kupon' : ($coupons->count() < 5 ? 'kupony' : 'kuponów') }}
            </span>
        </div>
    </div>

    {{-- Coupons --}}
    <div class="p-6 space-y-4">
        @forelse($coupons as $index => $coupon)
            <div class="border border-gray-200 rounded-lg p-4 {{ !$loop->last ? 'mb-4' : '' }}">
                {{-- Coupon Number Badge --}}
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 w-7 h-7 rounded-full bg-gray-100 flex items-center justify-center">
                        <span class="text-xs font-bold text-gray-600">{{ $index + 1 }}</span>
                    </div>

                    <div class="flex-1">
                        {{-- Numbers --}}
                        <div class="flex flex-wrap gap-2 mb-3">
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

                        {{-- Metadata Row --}}
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            {{-- Status Badge --}}
                            @php
                                $statusCfg = $statusConfig[$coupon->status] ?? $statusConfig['pending'];
                            @endphp
                            <span class="px-2 py-1 {{ $statusCfg['bgClass'] }} {{ $statusCfg['textClass'] }} rounded text-xs font-medium">
                                {{ $statusCfg['label'] }}
                            </span>

                            {{-- Confidence (CORE only) --}}
                            @if($strategy === 'core' && $coupon->ml_confidence)
                                <span class="text-gray-600">
                                    Confidence: <strong class="{{ $config['textClass'] }}">{{ number_format($coupon->ml_confidence * 100, 1) }}%</strong>
                                </span>
                            @endif

                            {{-- Verified At --}}
                            @if($coupon->verified_at)
                                <span class="text-gray-500 text-xs">
                                    Zweryfikowano: {{ $coupon->verified_at->format('d.m.Y H:i') }}
                                </span>
                            @endif
                        </div>
                    </div>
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
        <div x-data="{ expanded: false }" class="border-t border-gray-100">
            <button
                @click="expanded = !expanded"
                type="button"
                class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-gray-50 transition-colors"
                :aria-expanded="expanded.toString()"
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
                class="px-6 pb-6"
            >
                <div class="bg-gray-50 rounded-lg p-4 text-sm text-gray-700 leading-relaxed">
                    {{ $explanation }}
                </div>
            </div>
        </div>
    @endif
</div>
