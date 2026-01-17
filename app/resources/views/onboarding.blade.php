@extends('layouts.minimal')

@section('content')
<div class="bg-white rounded-lg shadow-sm p-6 md:p-8">
    {{-- Header --}}
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">
            <i class="fa-solid fa-hand-wave text-yellow-500 mr-2"></i>Witaj, {{ $user->name }}!
        </h1>
        <p class="text-gray-600">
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
                    Data urodzenia
                </label>
                <input
                    type="date"
                    id="birth_date"
                    name="birth_date"
                    x-model="formData.birth_date"
                    :min="minDate"
                    :max="maxDate"
                    @input="calculateAge"
                    :disabled="isSubmitting"
                    :class="{
                        'border-red-300 focus:border-red-500 focus:ring-red-500': errors.birth_date,
                        'border-gray-300 focus:border-blue-500 focus:ring-blue-500': !errors.birth_date
                    }"
                    class="block w-full rounded-md shadow-sm focus:outline-none focus:ring-2 px-3 py-2 text-base disabled:bg-gray-50 disabled:text-gray-500 disabled:cursor-not-allowed"
                    required
                >
                <p x-show="errors.birth_date" x-text="errors.birth_date" class="mt-1 text-sm text-red-600"></p>
            </div>

            {{-- Age Display --}}
            <div x-show="age !== null" x-cloak class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <p class="text-sm text-blue-800">
                    <span class="font-medium">Twój wiek:</span>
                    <span x-text="age"></span>
                    <span x-text="ageYearsText"></span>
                </p>
            </div>

            {{-- Info Box --}}
            <div class="bg-gray-50 border border-gray-200 rounded-md p-4">
                <p class="text-xs text-gray-600">
                    <i class="fa-solid fa-circle-info text-blue-500 mr-1"></i> Data urodzenia jest potrzebna do obliczenia Twojej Liczby Drogi Życia oraz znaku zodiaku,
                    które wykorzystujemy w strategii <strong>ASTRO</strong>.
                </p>
            </div>

            {{-- Submit Button --}}
            <button
                type="submit"
                :disabled="isSubmitting || !formData.birth_date"
                :class="{
                    'bg-gray-400 cursor-not-allowed': isSubmitting || !formData.birth_date,
                    'bg-blue-600 hover:bg-blue-700': !isSubmitting && formData.birth_date
                }"
                class="w-full text-white font-medium py-3 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
            >
                <span x-show="!isSubmitting">Kontynuuj</span>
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
