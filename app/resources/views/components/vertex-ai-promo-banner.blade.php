@props([
    'dismissible' => true
])

{{--
    Banner promocyjny dla Vertex AI.
    Pokazuje się użytkownikom, którzy nie mają skonfigurowanego Vertex AI.
    Można zamknąć - stan zapisywany w localStorage.
--}}
<div x-data="{ dismissed: localStorage.getItem('vertexAiPromoDismissed') === 'true' }"
     x-show="!dismissed"
     x-cloak
     class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-xl shadow-lg p-4 md:p-6 mb-6">
    <div class="flex items-start md:items-center justify-between gap-4">
        <div class="flex items-start md:items-center gap-4 flex-1">
            {{-- Icon --}}
            <div class="flex-shrink-0 w-10 h-10 md:w-12 md:h-12 bg-white/20 rounded-lg flex items-center justify-center">
                <svg class="w-6 h-6 md:w-7 md:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>

            {{-- Content --}}
            <div class="flex-1 min-w-0">
                <h3 class="text-white font-semibold text-sm md:text-base">
                    Ulepsz interpretacje snów z Vertex AI
                </h3>
                <p class="text-blue-100 text-xs md:text-sm mt-1 line-clamp-2">
                    Podłącz własne konto Google Cloud i otrzymuj dokładniejsze analizy symboli w Twoich snach.
                </p>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            <a href="{{ route('settings.vertex-ai') }}"
               class="inline-flex items-center px-3 py-1.5 md:px-4 md:py-2 bg-white text-blue-600 font-medium text-xs md:text-sm rounded-lg hover:bg-blue-50 transition-colors whitespace-nowrap">
                <span class="hidden sm:inline">Konfiguruj</span>
                <span class="sm:hidden">Włącz</span>
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            @if($dismissible)
            <button @click="dismissed = true; localStorage.setItem('vertexAiPromoDismissed', 'true')"
                    type="button"
                    class="p-1.5 text-white/70 hover:text-white hover:bg-white/10 rounded-lg transition-colors"
                    aria-label="Zamknij banner">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
            @endif
        </div>
    </div>
</div>
