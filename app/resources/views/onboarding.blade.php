@extends('layouts.minimal')

@section('content')
<div class="bg-white rounded-xl shadow-lg p-6 md:p-8 border border-gray-100">
    {{-- Header --}}
    <div class="text-center mb-8">
        <div class="w-16 h-16 bg-gradient-to-br from-blue-600 to-purple-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
            <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 mb-2">
            Witaj, {{ $user->name }}!
        </h1>
        <p class="text-gray-500">
            Aby kontynuować, podaj swoją datę urodzenia
        </p>
    </div>

    {{-- Onboarding Form Component --}}
    <div
        x-data="onboardingForm({
            minDate: '{{ $minDate }}',
            maxDate: '{{ $maxDate }}',
            csrfToken: '{{ csrf_token() }}'
        })"
        x-init="init()"
    >
        <form @submit.prevent="submitForm" class="space-y-6">
            {{-- Birth Date Field --}}
            <div>
                <label for="birth_date" class="block text-sm font-medium text-gray-700 mb-2">
                    <span class="flex items-center">
                        <svg class="w-4 h-4 mr-1.5 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                        </svg>
                        Data urodzenia
                    </span>
                </label>
                <input
                    type="date"
                    id="birth_date"
                    name="birth_date"
                    data-testid="birth-date-input"
                    x-model="formData.birth_date"
                    :min="minDate"
                    :max="maxDate"
                    @input="calculateAge"
                    :disabled="isSubmitting"
                    :class="{
                        'border-red-300 focus:border-red-500 focus:ring-red-500': errors.birth_date,
                        'border-gray-300 focus:border-purple-500 focus:ring-purple-500': !errors.birth_date
                    }"
                    class="block w-full rounded-lg shadow-sm focus:outline-none focus:ring-2 px-4 py-3 text-base disabled:bg-gray-50 disabled:text-gray-500 disabled:cursor-not-allowed"
                    required
                >
                <p x-show="errors.birth_date" x-text="errors.birth_date" class="mt-1 text-sm text-red-600"></p>
            </div>

            {{-- Age Display --}}
            <div x-show="age !== null" x-cloak class="bg-gradient-to-r from-blue-50 to-purple-50 border border-purple-200 rounded-lg p-4">
                <p class="text-sm text-purple-800 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium">Twój wiek:</span>
                    <span class="ml-1" x-text="age"></span>
                    <span class="ml-1" x-text="ageYearsText"></span>
                </p>
            </div>

            {{-- Info Box --}}
            <div class="bg-gradient-to-r from-amber-50 to-amber-100 border border-amber-200 rounded-lg p-4">
                <p class="text-sm text-amber-800 flex items-start">
                    <svg class="w-5 h-5 mr-2 text-amber-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    <span>
                        Data urodzenia jest potrzebna do obliczenia Twojej <strong class="text-amber-900">Liczby Drogi Życia</strong> oraz <strong class="text-amber-900">znaku zodiaku</strong>, które wykorzystujemy w strategii ASTRO.
                    </span>
                </p>
            </div>

            {{-- Submit Button --}}
            <button
                type="submit"
                data-testid="onboarding-submit"
                :disabled="isSubmitting || !formData.birth_date"
                :class="{
                    'bg-gray-300 cursor-not-allowed': isSubmitting || !formData.birth_date,
                    'bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 shadow-lg hover:shadow-xl': !isSubmitting && formData.birth_date
                }"
                class="w-full text-white font-medium py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition-all"
            >
                <span x-show="!isSubmitting" class="flex items-center justify-center">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-8.707l-3-3a1 1 0 00-1.414 1.414L10.586 9H7a1 1 0 100 2h3.586l-1.293 1.293a1 1 0 101.414 1.414l3-3a1 1 0 000-1.414z" clip-rule="evenodd"/>
                    </svg>
                    Kontynuuj
                </span>
                <span x-show="isSubmitting" class="flex items-center justify-center">
                    <svg class="animate-spin h-5 w-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Zapisuję...
                </span>
            </button>
        </form>
    </div>
</div>
@endsection
