@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-3xl">
    {{-- Page Header with Breadcrumb --}}
    <div class="mb-6">
        <nav class="text-sm text-gray-500 mb-2">
            <a href="{{ route('profile.show') }}" class="hover:text-blue-600">Profil</a>
            <span class="mx-2">/</span>
            <span class="text-gray-900">Ustawienia Vertex AI</span>
        </nav>
        <h1 class="text-2xl font-bold text-gray-900">Ustawienia Vertex AI</h1>
        <p class="text-sm text-gray-600 mt-1">
            Skonfiguruj integrację z Google Cloud dla dokładniejszych interpretacji snów
        </p>
    </div>

    {{-- Main Alpine Component --}}
    <div x-data="vertexAiSettings(@js($config))" class="space-y-6">

        {{-- Status Card --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800">Status integracji</h2>

                {{-- Status Badge --}}
                <template x-if="hasExistingConfig && enabled">
                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                        <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
                        </svg>
                        Aktywne
                    </span>
                </template>
                <template x-if="hasExistingConfig && !enabled">
                    <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium">
                        <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z"/>
                        </svg>
                        Wstrzymane
                    </span>
                </template>
                <template x-if="!hasExistingConfig">
                    <span class="px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-sm font-medium">
                        <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"/>
                        </svg>
                        Nieskonfigurowane
                    </span>
                </template>
            </div>

            {{-- Benefits List --}}
            <div class="bg-blue-50 rounded-lg p-4">
                <h3 class="font-medium text-blue-900 mb-2">Korzyści z Vertex AI:</h3>
                <ul class="text-sm text-blue-800 space-y-2">
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        <span>Dokładniejsza interpretacja symboli snu przez AI</span>
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z"/>
                        </svg>
                        <span>Spersonalizowane wyjaśnienia "dlaczego te liczby"</span>
                    </li>
                    <li class="flex items-start">
                        <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                        </svg>
                        <span>Twoje dane przetwarzane na Twoim koncie Google Cloud</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Configuration Form --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">Konfiguracja</h2>

            <form @submit.prevent="save" class="space-y-4">
                {{-- Project ID --}}
                <div>
                    <label for="project-id" class="block text-sm font-medium text-gray-700">
                        Google Cloud Project ID <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="project-id"
                           x-model="projectId"
                           placeholder="my-project-123456"
                           :disabled="saving"
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                           :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': errors.project_id }">
                    <p x-show="errors.project_id" x-text="errors.project_id?.[0]" class="mt-1 text-sm text-red-600" x-transition></p>
                    <p class="mt-1 text-xs text-gray-500">
                        Znajdziesz go w
                        <a href="https://console.cloud.google.com/" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                            Google Cloud Console
                        </a>
                    </p>
                </div>

                {{-- Service Account Key --}}
                <div>
                    <label for="service-key" class="block text-sm font-medium text-gray-700">
                        Service Account Key (JSON)
                        <template x-if="!hasExistingConfig">
                            <span class="text-red-500">*</span>
                        </template>
                        <template x-if="hasExistingConfig">
                            <span class="text-gray-400 font-normal">(pozostaw puste, aby zachować obecny)</span>
                        </template>
                    </label>
                    <textarea id="service-key"
                              x-model="serviceAccountKey"
                              rows="4"
                              :disabled="saving"
                              placeholder='{"type": "service_account", "project_id": "...", ...}'
                              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 font-mono text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                              :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': errors.service_account_key }"></textarea>
                    <p x-show="errors.service_account_key" x-text="errors.service_account_key?.[0]" class="mt-1 text-sm text-red-600" x-transition></p>
                    <p class="mt-1 text-xs text-gray-500">
                        Klucz jest szyfrowany i bezpiecznie przechowywany. Nigdy nie jest wyświetlany ponownie.
                    </p>
                </div>

                {{-- Region --}}
                <div>
                    <label for="region" class="block text-sm font-medium text-gray-700">
                        Region <span class="text-red-500">*</span>
                    </label>
                    <select id="region"
                            x-model="region"
                            :disabled="saving"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed">
                        @foreach($regions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Model Selection --}}
                <div>
                    <label for="model-id" class="block text-sm font-medium text-gray-700">
                        Model Gemini <span class="text-red-500">*</span>
                    </label>
                    <select id="model-id"
                            x-model="modelId"
                            :disabled="saving"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed">
                        @foreach($models as $value => $model)
                            <option value="{{ $value }}">{{ $model['name'] }} - {{ $model['description'] }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">
                        Wybierz model AI do interpretacji snów. Różne modele mają różną wydajność i cenę.
                    </p>
                </div>

                {{-- Enable Toggle --}}
                <div class="flex items-center">
                    <input type="checkbox"
                           id="enabled"
                           x-model="enabled"
                           :disabled="saving"
                           class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 disabled:opacity-50">
                    <label for="enabled" class="ml-2 text-sm text-gray-700">
                        Włącz interpretację snów przez Vertex AI
                    </label>
                </div>

                {{-- Test Connection Section --}}
                <div class="pt-4 border-t border-gray-200">
                    <button type="button"
                            @click="testConnection()"
                            :disabled="!projectId || testing || saving"
                            class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg x-show="testing" class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <svg x-show="!testing" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span x-text="testing ? 'Testowanie...' : 'Testuj połączenie'"></span>
                    </button>

                    {{-- Test Result --}}
                    <div x-show="testResult" x-transition class="mt-3">
                        <template x-if="testResult?.success">
                            <div class="flex items-center text-green-700 bg-green-50 rounded-md px-3 py-2">
                                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                                </svg>
                                <span x-text="testResult.message"></span>
                            </div>
                        </template>
                        <template x-if="testResult && !testResult.success">
                            <div class="flex items-center text-red-700 bg-red-50 rounded-md px-3 py-2">
                                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/>
                                </svg>
                                <span x-text="testResult.message"></span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-col sm:flex-row gap-3 pt-4">
                    <button type="submit"
                            :disabled="!isFormValid || saving"
                            class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <svg x-show="saving" class="animate-spin -ml-1 mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="saving ? 'Zapisywanie...' : 'Zapisz ustawienia'"></span>
                    </button>

                    <button x-show="hasExistingConfig"
                            type="button"
                            @click="showModal = true"
                            :disabled="saving"
                            class="inline-flex items-center justify-center px-4 py-2 bg-red-50 text-red-700 font-medium rounded-md hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-50 transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Usuń konfigurację
                    </button>
                </div>
            </form>
        </div>

        {{-- Help Section --}}
        <div class="bg-gray-50 rounded-lg p-6">
            <h3 class="font-semibold text-gray-800 mb-3">Jak skonfigurować Vertex AI?</h3>
            <ol class="text-sm text-gray-600 space-y-3 list-decimal list-inside">
                <li>
                    Utwórz projekt w
                    <a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                        Google Cloud Console
                    </a>
                </li>
                <li>
                    Włącz
                    <a href="https://console.cloud.google.com/apis/library/aiplatform.googleapis.com" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                        Vertex AI API
                    </a>
                    w projekcie
                </li>
                <li>
                    Przejdź do
                    <a href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" rel="noopener" class="text-blue-600 hover:underline">
                        IAM & Admin → Service Accounts
                    </a>
                </li>
                <li>Utwórz nowy Service Account z rolą "Vertex AI User"</li>
                <li>Wygeneruj klucz JSON (Actions → Manage keys → Add key → JSON)</li>
                <li>Wklej zawartość pliku JSON powyżej i zapisz</li>
            </ol>
            {{-- Free Trial Info --}}
            <div class="mt-4 p-4 bg-green-50 border border-green-200 rounded-lg">
                <div class="flex items-start">
                    <svg class="w-5 h-5 text-green-600 flex-shrink-0 mr-3 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-medium text-green-800">
                            Bezpłatny okres próbny ze środkami 300 USD
                        </p>
                        <p class="text-xs text-green-700 mt-1">
                            Rozpocznij bezpłatny okres próbny Google Cloud. Gdy środki się skończą, nie pobierzemy żadnych opłat.
                        </p>
                        <a href="https://cloud.google.com/free" target="_blank" rel="noopener"
                           class="inline-flex items-center text-xs text-green-700 hover:text-green-900 font-medium mt-2">
                            Dowiedz się więcej
                            <svg class="w-3 h-3 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Pricing Info --}}
            <div class="mt-3 p-3 bg-yellow-50 rounded-md">
                <p class="text-xs text-yellow-800">
                    <svg class="inline w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"/>
                    </svg>
                    <strong>Wskazówka:</strong> Po okresie próbnym Vertex AI oferuje darmowy tier z limitem zapytań.
                    <a href="https://cloud.google.com/vertex-ai/pricing" target="_blank" rel="noopener" class="underline">
                        Sprawdź aktualne ceny
                    </a>
                </p>
            </div>
        </div>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="delete-vertex-config" title="Usuń konfigurację Vertex AI" maxWidth="md">
            <div class="space-y-4">
                <div class="flex items-start p-4 bg-red-50 rounded-lg">
                    <svg class="w-6 h-6 text-red-600 flex-shrink-0 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <p class="text-red-800 font-medium">Czy na pewno chcesz usunąć konfigurację?</p>
                        <p class="text-red-700 text-sm mt-1">
                            System wróci do trybu podstawowego bez interpretacji snów przez AI.
                            Klucz Service Account zostanie trwale usunięty.
                        </p>
                    </div>
                </div>
            </div>

            <x-slot:footer>
                <button type="button"
                        @click="closeDeleteModal()"
                        :disabled="deleting"
                        class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 disabled:opacity-50">
                    Anuluj
                </button>
                <button type="button"
                        @click="deleteConfig()"
                        :disabled="deleting"
                        class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-50">
                    <svg x-show="deleting" class="animate-spin -ml-1 mr-2 h-4 w-4 inline" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span x-text="deleting ? 'Usuwanie...' : 'Usuń konfigurację'"></span>
                </button>
            </x-slot:footer>
        </x-modal>
    </div>
</div>
@endsection
