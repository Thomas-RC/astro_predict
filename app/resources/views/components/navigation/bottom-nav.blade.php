@props(['class' => ''])

<nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 pb-safe {{ $class }}" role="navigation" aria-label="Nawigacja mobilna">
    <div class="flex justify-around items-center py-2">
        {{-- Generator --}}
        <a href="/dashboard"
           class="flex flex-col items-center space-y-1 {{ request()->is('dashboard') ? 'text-blue-600' : 'text-gray-500' }} transition"
           aria-label="Generator strategii">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
            <span class="text-xs font-medium">Generator</span>
        </a>

        {{-- Historia --}}
        <a href="/history"
           class="flex flex-col items-center space-y-1 {{ request()->is('history*') ? 'text-blue-600' : 'text-gray-500' }} transition"
           aria-label="Historia sesji">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z"/>
            </svg>
            <span class="text-xs font-medium">Historia</span>
        </a>

        {{-- Statystyki --}}
        <a href="/stats"
           class="flex flex-col items-center space-y-1 {{ request()->is('stats') ? 'text-blue-600' : 'text-gray-500' }} transition"
           aria-label="Statystyki">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
            </svg>
            <span class="text-xs font-medium">Statystyki</span>
        </a>

        {{-- Profil --}}
        <a href="/profile"
           class="flex flex-col items-center space-y-1 {{ request()->is('profile') ? 'text-blue-600' : 'text-gray-500' }} transition"
           aria-label="Profil użytkownika">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/>
            </svg>
            <span class="text-xs font-medium">Profil</span>
        </a>
    </div>
</nav>
