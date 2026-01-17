@php
$tabConfig = [
    'core' => ['name' => 'CORE', 'color' => 'blue'],
    'shadow' => ['name' => 'SHADOW', 'color' => 'purple'],
    'astro' => ['name' => 'ASTRO', 'color' => 'amber'],
];
@endphp

{{-- Tab Navigation --}}
<div class="border-b border-gray-200">
    <nav class="flex space-x-8" aria-label="Tabs">
        @foreach($tabConfig as $key => $config)
            <button
                @click="activeTab = '{{ $key }}'"
                :class="activeTab === '{{ $key }}'
                    ? 'border-{{ $config['color'] }}-600 text-{{ $config['color'] }}-600'
                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                class="py-4 px-1 border-b-2 font-medium text-sm whitespace-nowrap transition-colors"
                :aria-selected="activeTab === '{{ $key }}'"
                role="tab"
            >
                <span class="flex items-center space-x-2">
                    <span>{{ $config['name'] }}</span>
                    <span class="text-xs opacity-75">
                        ({{ $baskets[$key]->count() }})
                    </span>
                </span>
            </button>
        @endforeach
    </nav>
</div>

{{-- Tab Content --}}
<div class="mt-6" role="tabpanel">
    @foreach(['core', 'shadow', 'astro'] as $strategy)
        <div x-show="activeTab === '{{ $strategy }}'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             style="display: none;">
            <x-basket-card-readonly
                :strategy="$strategy"
                :coupons="$baskets[$strategy]"
                :draw-result="$drawResult"
            />
        </div>
    @endforeach
</div>
