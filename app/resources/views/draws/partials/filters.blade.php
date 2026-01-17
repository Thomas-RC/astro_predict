{{-- Filters Section (Traditional GET form - P0 MVP) --}}
<div class="bg-white rounded-lg shadow-md p-4">
    <form method="GET" action="{{ route('draws.index') }}" class="flex flex-col md:flex-row flex-wrap gap-4 items-end">
        {{-- Date From --}}
        <div class="w-full md:flex-1 md:min-w-[180px]">
            <label for="from" class="block text-sm font-medium text-gray-700 mb-1">
                Data od
            </label>
            <input type="date"
                   id="from"
                   name="from"
                   value="{{ request('from') }}"
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        {{-- Date To --}}
        <div class="w-full md:flex-1 md:min-w-[180px]">
            <label for="to" class="block text-sm font-medium text-gray-700 mb-1">
                Data do
            </label>
            <input type="date"
                   id="to"
                   name="to"
                   value="{{ request('to') }}"
                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        </div>

        {{-- Time Slot --}}
        <div class="w-full md:flex-1 md:min-w-[180px]">
            <label for="time_slot" class="block text-sm font-medium text-gray-700 mb-1">
                Slot czasowy
            </label>
            <select id="time_slot"
                    name="time_slot"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                <option value="">Wszystkie</option>
                <option value="afternoon" {{ request('time_slot') === 'afternoon' ? 'selected' : '' }}>
                    Popołudnie (14:00)
                </option>
                <option value="evening" {{ request('time_slot') === 'evening' ? 'selected' : '' }}>
                    Wieczór (22:00)
                </option>
            </select>
        </div>

        {{-- Actions --}}
        <div class="w-full md:w-auto flex gap-2">
            <button type="submit"
                    class="flex-1 md:flex-none px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors text-sm font-medium">
                <span class="flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    Filtruj
                </span>
            </button>

            @if(request()->anyFilled(['from', 'to', 'time_slot']))
                <a href="{{ route('draws.index') }}"
                   class="flex-1 md:flex-none px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors text-sm font-medium text-center">
                    <span class="flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Wyczyść
                    </span>
                </a>
            @endif
        </div>
    </form>

    {{-- Active Filters Summary --}}
    @if(request()->anyFilled(['from', 'to', 'time_slot']))
        <div class="mt-3 pt-3 border-t border-gray-100">
            <p class="text-xs text-gray-500">
                Aktywne filtry:
                @if(request('from'))
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 ml-1">
                        Od: {{ request('from') }}
                    </span>
                @endif
                @if(request('to'))
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 ml-1">
                        Do: {{ request('to') }}
                    </span>
                @endif
                @if(request('time_slot'))
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 ml-1">
                        {{ request('time_slot') === 'afternoon' ? 'Popołudnie' : 'Wieczór' }}
                    </span>
                @endif
            </p>
        </div>
    @endif
</div>
