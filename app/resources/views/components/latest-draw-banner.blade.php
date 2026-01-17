@props(['draw'])

<div class="sticky top-0 z-10 bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-xl shadow-xl p-4 md:p-6 mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        {{-- Label & Date --}}
        <div class="flex items-center gap-4">
            {{-- Icon --}}
            <div class="w-12 h-12 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
            </div>
            <div class="text-center md:text-left">
                <p class="text-sm font-medium text-blue-200 flex items-center">
                    <span class="w-2 h-2 bg-green-400 rounded-full mr-2 animate-pulse"></span>
                    Najnowsze Losowanie
                </p>
                <p class="text-lg md:text-xl font-bold">
                    {{ $draw->draw_date->format('d.m.Y') }}
                    <span class="text-blue-300 mx-1">•</span>
                    <span class="inline-flex items-center">
                        @if($draw->time_slot === 'afternoon')
                            <svg class="w-4 h-4 mr-1 text-amber-300" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/>
                            </svg>
                            14:00
                        @else
                            <svg class="w-4 h-4 mr-1 text-indigo-300" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                            </svg>
                            22:00
                        @endif
                    </span>
                </p>
                <p class="text-xs text-blue-300 mt-1">
                    {{ $draw->draw_date->diffForHumans() }}
                </p>
            </div>
        </div>

        {{-- Numbers --}}
        <div class="flex flex-wrap gap-2 justify-center md:justify-end" role="group" aria-label="Najnowsze wylosowane liczby">
            @foreach($draw->numbers as $number)
                <div class="w-10 h-10 md:w-12 md:h-12 bg-white text-indigo-700 rounded-xl flex items-center justify-center font-bold text-sm md:text-lg shadow-lg transition-transform hover:scale-110 hover:shadow-xl"
                     role="img"
                     aria-label="Liczba {{ $number }}">
                    {{ $number }}
                </div>
            @endforeach
        </div>
    </div>
</div>
