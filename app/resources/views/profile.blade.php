@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-3xl">
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Profil użytkownika</h1>
        <p class="text-sm text-gray-600 mt-1">Zarządzaj swoimi danymi i preferencjami</p>
    </div>

    {{-- Main Card with Profile Editor Alpine Component --}}
    <div class="bg-white rounded-lg shadow-md p-6" x-data="profileEditor(@json($user))">

        {{-- Read-only Section --}}
        <div class="mb-6 pb-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Informacje o koncie</h2>

            <div class="space-y-4">
                {{-- Email (read-only) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-500">Email</label>
                    <p class="mt-1 text-gray-900">{{ $user['email'] }}</p>
                </div>

                {{-- Zodiac Sign (read-only) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-500">Znak zodiaku</label>
                    <p class="mt-1 text-gray-900">
                        @if($user['zodiac_sign'])
                            {{ $user['zodiac_sign'] }}
                        @else
                            <span class="text-gray-400 italic">Nie określono</span>
                        @endif
                    </p>
                </div>

                {{-- Life Path Number (read-only) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-500">Liczba Drogi Życia</label>
                    <p class="mt-1 text-gray-900">
                        @if($user['life_path_number'])
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-astro-100 text-astro-700 font-bold">
                                {{ $user['life_path_number'] }}
                            </span>
                        @else
                            <span class="text-gray-400 italic">Nie określono</span>
                        @endif
                    </p>
                </div>

                {{-- Account Created (read-only) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-500">Konto utworzono</label>
                    <p class="mt-1 text-gray-900">{{ \Carbon\Carbon::parse($user['created_at'])->format('d.m.Y') }}</p>
                </div>
            </div>
        </div>

        {{-- Editable Section --}}
        <div class="mb-6 pb-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Dane osobowe</h2>

            <form @submit.prevent="save" class="space-y-4">
                {{-- Name Input --}}
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">
                        Imię
                        <span class="text-red-500" aria-label="pole wymagane">*</span>
                    </label>
                    <input
                        type="text"
                        id="name"
                        x-model="name"
                        :disabled="saving"
                        aria-describedby="name-error"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': errors.name }"
                    >
                    <p
                        x-show="errors.name"
                        x-text="errors.name?.[0]"
                        id="name-error"
                        class="mt-1 text-sm text-red-600"
                        role="alert"
                        x-transition
                    ></p>
                </div>

                {{-- Birth Date Input --}}
                <div>
                    <label for="birth_date" class="block text-sm font-medium text-gray-700">
                        Data urodzenia
                        <span class="text-red-500" aria-label="pole wymagane">*</span>
                    </label>
                    <input
                        type="date"
                        id="birth_date"
                        x-model="birthDate"
                        :disabled="saving"
                        aria-describedby="birth-date-help birth-date-error"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': errors.birth_date || (age !== null && age < 18) }"
                    >
                    <p id="birth-date-help" class="mt-1 text-sm text-gray-500">
                        <span x-show="age !== null" x-text="'Wiek: ' + age + ' lat'"></span>
                    </p>
                    <p
                        x-show="age !== null && age < 18"
                        class="mt-1 text-sm text-red-600"
                        role="alert"
                    >Musisz mieć ukończone 18 lat</p>
                    <p
                        x-show="errors.birth_date"
                        x-text="errors.birth_date?.[0]"
                        id="birth-date-error"
                        class="mt-1 text-sm text-red-600"
                        role="alert"
                        x-transition
                    ></p>
                </div>

                {{-- Save Button --}}
                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="!hasChanges || !isValid || saving"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        {{-- Spinner (visible when saving) --}}
                        <svg
                            x-show="saving"
                            class="animate-spin -ml-1 mr-3 h-5 w-5 text-white"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>

                        <span x-text="saving ? 'Zapisywanie...' : 'Zapisz zmiany'"></span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Integrations Section --}}
        <div class="mb-6 pb-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Integracje</h2>

            {{-- Vertex AI Integration Card --}}
            <a href="{{ route('settings.vertex-ai') }}"
               class="block p-4 bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors group">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        {{-- Icon --}}
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>

                        {{-- Info --}}
                        <div>
                            <div class="font-medium text-gray-900 group-hover:text-blue-600 transition-colors">
                                Vertex AI (Gemini)
                            </div>
                            <div class="text-sm text-gray-500">
                                @if($vertexAi)
                                    @if($vertexAi['enabled'])
                                        <span class="text-green-600">Aktywne</span> • {{ $vertexAi['project_id'] }}
                                    @else
                                        <span class="text-yellow-600">Wstrzymane</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">Nieskonfigurowane</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Arrow --}}
                    <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </div>
            </a>
        </div>

        {{-- Account Actions Section --}}
        <div>
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Zarządzanie kontem</h2>

            <div class="flex flex-col sm:flex-row gap-3">
                {{-- Logout Button --}}
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors"
                    >
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        Wyloguj się
                    </button>
                </form>

                {{-- Delete Account Button --}}
                <button
                    type="button"
                    @click="showModal = true"
                    class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 bg-red-50 text-red-700 font-medium rounded-md hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Usuń konto
                </button>
            </div>
        </div>

        {{-- Delete Account Modal --}}
        <x-modal name="delete-account" title="Usuń konto" maxWidth="md">
            <div class="space-y-4">
                {{-- Warning Message --}}
                <div class="flex items-start p-4 bg-red-50 rounded-lg">
                    <svg class="w-6 h-6 text-red-600 flex-shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <p class="text-red-800 font-medium">Ta akcja jest nieodwracalna!</p>
                        <p class="text-red-700 text-sm mt-1">Wszystkie Twoje dane zostaną trwale usunięte, w tym historia sesji predykcji.</p>
                    </div>
                </div>

                {{-- Confirmation Input --}}
                <div>
                    <label for="confirmation" class="block text-sm font-medium text-gray-700">
                        Aby potwierdzić, wpisz <strong class="text-red-600">USUŃ</strong>
                    </label>
                    <input
                        type="text"
                        id="confirmation"
                        x-model="confirmationText"
                        :disabled="deleting"
                        placeholder="USUŃ"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                </div>
            </div>

            <x-slot:footer>
                {{-- Cancel Button --}}
                <button
                    type="button"
                    @click="closeDeleteModal()"
                    :disabled="deleting"
                    class="inline-flex justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 disabled:opacity-50 sm:ml-3 sm:w-auto"
                >
                    Anuluj
                </button>

                {{-- Confirm Delete Button --}}
                <button
                    type="button"
                    @click="confirmDelete()"
                    :disabled="!canDelete || deleting"
                    class="inline-flex justify-center rounded-md border border-transparent bg-red-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed sm:ml-3 sm:w-auto"
                >
                    {{-- Spinner --}}
                    <svg
                        x-show="deleting"
                        class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="deleting ? 'Usuwanie...' : 'Usuń konto'"></span>
                </button>
            </x-slot:footer>
        </x-modal>
    </div>
</div>
@endsection
