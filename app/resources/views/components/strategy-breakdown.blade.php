{{--
    Strategy Breakdown Component

    Komponent karty z podsumowaniem skuteczności danej strategii.

    @props
    - strategy (string) - Typ strategii: 'core', 'shadow', 'astro'
    - data (array) - Dane strategii: coupon_count, hits, hit_rate
--}}

@props([
    'strategy',
    'data'
])

@php
$strategyConfig = [
    'core' => [
        'name' => 'CORE',
        'description' => 'ML + AI Analysis',
        'icon' => 'bullseye',
        'gradient' => 'from-blue-500 to-blue-700',
        'gradientLight' => 'from-blue-50 to-blue-100',
        'progressGradient' => 'from-blue-500 to-blue-600',
        'text' => 'text-blue-600',
        'badge' => 'bg-blue-100 text-blue-700',
    ],
    'shadow' => [
        'name' => 'SHADOW',
        'description' => 'Cold Numbers',
        'icon' => 'moon',
        'gradient' => 'from-purple-500 to-purple-700',
        'gradientLight' => 'from-purple-50 to-purple-100',
        'progressGradient' => 'from-purple-500 to-purple-600',
        'text' => 'text-purple-600',
        'badge' => 'bg-purple-100 text-purple-700',
    ],
    'astro' => [
        'name' => 'ASTRO',
        'description' => 'Numerology',
        'icon' => 'star',
        'gradient' => 'from-amber-500 to-amber-600',
        'gradientLight' => 'from-amber-50 to-amber-100',
        'progressGradient' => 'from-amber-500 to-amber-600',
        'text' => 'text-amber-600',
        'badge' => 'bg-amber-100 text-amber-700',
    ],
];

$config = $strategyConfig[$strategy] ?? $strategyConfig['core'];
$hitRatePercent = round($data['hit_rate'] * 100, 1);
$totalHits = ($data['hits']['hit_3'] ?? 0) + ($data['hits']['hit_4'] ?? 0) + ($data['hits']['hit_5'] ?? 0);
@endphp

<div class="bg-white rounded-xl shadow-md hover:shadow-lg transition-shadow overflow-hidden border border-gray-100">
    {{-- Header --}}
    <div class="px-4 py-4 sm:px-6 bg-gradient-to-r {{ $config['gradientLight'] }}">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                {{-- Icon --}}
                <div class="w-10 h-10 bg-gradient-to-br {{ $config['gradient'] }} rounded-lg flex items-center justify-center shadow-md">
                    @if($config['icon'] === 'bullseye')
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12zm0-2a4 4 0 100-8 4 4 0 000 8zm0-2a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                        </svg>
                    @elseif($config['icon'] === 'moon')
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                        </svg>
                    @else
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    @endif
                </div>
                <div>
                    <h3 class="text-lg font-bold {{ $config['text'] }}">{{ $config['name'] }}</h3>
                    <p class="text-xs text-gray-500">{{ $config['description'] }}</p>
                </div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium {{ $config['badge'] }}">
                <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M2 6a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 100 4v2a2 2 0 01-2 2H4a2 2 0 01-2-2v-2a2 2 0 100-4V6z"/>
                </svg>
                {{ $data['coupon_count'] }}
            </span>
        </div>
    </div>

    {{-- Body --}}
    <div class="px-4 py-4 sm:px-6 space-y-4">
        {{-- Hit Rate Progress --}}
        <div>
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-600">Skuteczność</span>
                <span class="text-sm font-bold {{ $config['text'] }}">{{ $hitRatePercent }}%</span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-3" role="progressbar" aria-valuenow="{{ $hitRatePercent }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-3 rounded-full bg-gradient-to-r {{ $config['progressGradient'] }} transition-all duration-500 shadow-sm" style="width: {{ min($hitRatePercent, 100) }}%"></div>
            </div>
        </div>

        {{-- Hits Breakdown --}}
        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-gray-600">Trafienia</p>
                <p class="text-sm font-bold text-gray-900">{{ $totalHits }}</p>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center">
                {{-- Hit 3/5 --}}
                <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg p-3 border border-gray-100">
                    <p class="text-xs text-gray-500 mb-1">3/5</p>
                    <p class="text-xl font-bold text-gray-900">{{ $data['hits']['hit_3'] ?? 0 }}</p>
                </div>

                {{-- Hit 4/5 --}}
                <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg p-3 border border-gray-100">
                    <p class="text-xs text-gray-500 mb-1">4/5</p>
                    <p class="text-xl font-bold text-gray-900">{{ $data['hits']['hit_4'] ?? 0 }}</p>
                </div>

                {{-- Hit 5/5 --}}
                <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg p-3 border border-gray-100">
                    <p class="text-xs text-gray-500 mb-1">5/5</p>
                    <p class="text-xl font-bold text-gray-900">{{ $data['hits']['hit_5'] ?? 0 }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
