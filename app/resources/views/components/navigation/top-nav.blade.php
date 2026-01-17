@props(['class' => ''])

<nav class="bg-white shadow-sm {{ $class }}">
    <div class="container mx-auto px-4 py-4 flex items-center justify-between max-w-7xl">
        {{-- Logo --}}
        <a href="/dashboard" class="flex items-center space-x-2">
            <svg class="w-8 h-8 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
            <span class="text-xl font-bold text-gray-900">LotteryAI</span>
        </a>

        {{-- Main Navigation --}}
        <div class="flex items-center space-x-6">
            <a href="/dashboard" class="text-gray-700 hover:text-blue-600 transition {{ request()->is('dashboard') ? 'font-semibold text-blue-600' : '' }}">
                Generator
            </a>
            <a href="/history" class="text-gray-700 hover:text-blue-600 transition {{ request()->is('history*') ? 'font-semibold text-blue-600' : '' }}">
                Historia
            </a>
            <a href="/stats" class="text-gray-700 hover:text-blue-600 transition {{ request()->is('stats') ? 'font-semibold text-blue-600' : '' }}">
                Statystyki
            </a>
            <a href="/draws" class="text-gray-700 hover:text-blue-600 transition {{ request()->is('draws') ? 'font-semibold text-blue-600' : '' }}">
                Losowania
            </a>
        </div>

        {{-- User Menu --}}
        <div x-data="{ open: false }" class="relative">
            <button @click="open = !open" class="flex items-center space-x-2">
                <img src="{{ auth()->user()->avatar ?? 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()->name) }}"
                     alt="Avatar"
                     class="w-8 h-8 rounded-full">
                <span class="text-sm font-medium text-gray-700">{{ auth()->user()->name }}</span>
                <svg class="w-4 h-4 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/>
                </svg>
            </button>

            {{-- Dropdown --}}
            <div x-show="open"
                 @click.away="open = false"
                 x-transition:enter="transition ease-out duration-100"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-75"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50"
                 style="display: none;">
                <a href="/profile" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">
                    Profil
                </a>
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">
                        Wyloguj
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
