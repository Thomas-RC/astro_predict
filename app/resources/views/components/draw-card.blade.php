@props(['draw'])

<article class="bg-white rounded-xl shadow-md border border-gray-100 p-4 md:p-6 hover:shadow-lg transition-shadow duration-200">
    {{-- Header: Date & Time Slot --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <div class="flex items-center gap-3">
            {{-- Calendar Icon --}}
            <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-purple-600 rounded-xl flex flex-col items-center justify-center shadow-md text-white">
                <span class="text-xs font-medium uppercase leading-none">{{ $draw->draw_date->translatedFormat('M') }}</span>
                <span class="text-lg font-bold leading-none">{{ $draw->draw_date->format('d') }}</span>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-gray-900">
                    {{ $draw->draw_date->format('d.m.Y') }}
                </h3>
                <p class="text-sm text-gray-500">
                    {{ $draw->draw_date->translatedFormat('l') }}
                </p>
            </div>
        </div>

        {{-- Badge: Time Slot --}}
        <span class="inline-flex items-center self-start px-3 py-1.5 rounded-lg text-sm font-medium
            {{ $draw->time_slot === 'afternoon' ? 'bg-gradient-to-r from-amber-50 to-amber-100 text-amber-700 border border-amber-200' : 'bg-gradient-to-r from-indigo-50 to-indigo-100 text-indigo-700 border border-indigo-200' }}"
            aria-label="Slot czasowy: {{ $draw->time_slot === 'afternoon' ? 'Popołudnie' : 'Wieczór' }}">
            @if($draw->time_slot === 'afternoon')
                <svg class="w-4 h-4 mr-1.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/>
                </svg>
                14:00
            @else
                <svg class="w-4 h-4 mr-1.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                </svg>
                22:00
            @endif
        </span>
    </div>

    {{-- Numbers --}}
    <div class="flex flex-wrap gap-2 justify-center sm:justify-start" role="group" aria-label="Wylosowane liczby">
        @foreach($draw->numbers as $number)
            <x-number-ball :number="$number" status="neutral" size="lg" />
        @endforeach
    </div>

    {{-- Metadata --}}
    <div class="mt-4 pt-3 border-t border-gray-100 text-xs text-gray-400 flex items-center justify-between">
        <span class="flex items-center">
            <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/>
            </svg>
            ID: {{ $draw->id }}
        </span>
        <span class="flex items-center">
            <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
            </svg>
            {{ $draw->created_at->diffForHumans() }}
        </span>
    </div>
</article>
