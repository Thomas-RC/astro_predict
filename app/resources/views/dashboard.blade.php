@extends('layouts.app', ['title' => 'Generator Strategii'])

@section('content')
@php
    $hasVertexAi = $hasVertexAi ?? false;
@endphp
<div class="max-w-7xl mx-auto">
    {{-- Vertex AI Promo Banner (only for users without config) --}}
    @unless($hasVertexAi)
        <x-vertex-ai-promo-banner />
    @endunless

    {{-- Page Header --}}
    <div class="mb-8">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 bg-gradient-to-br from-blue-600 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg">
                <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Generator Strategii</h1>
                <p class="text-gray-500 mt-1">
                    Stwórz spersonalizowaną strategię kuponów Multi Multi
                </p>
            </div>
        </div>
    </div>

    {{-- Main Alpine Component --}}
    <div x-data="sessionGenerator({
            minBudget: {{ $minBudget }},
            couponPrice: {{ $couponPrice }},
            today: '{{ $today }}',
            maxDate: '{{ $maxDate }}'
        })">

        {{-- Form Card --}}
        <div x-show="result === null && !loading" class="bg-white rounded-xl shadow-md p-6 md:p-8 mb-8 border border-gray-100">
            <form @submit.prevent="generateSession">
                {{-- Dream Text --}}
                <div class="mb-6">
                    <label for="dream-text" class="block text-sm font-medium text-gray-700 mb-2">
                        <span class="flex items-center">
                            <svg class="w-4 h-4 mr-1.5 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                            </svg>
                            Opisz swój sen (opcjonalnie)
                        </span>
                    </label>
                    <textarea
                        id="dream-text"
                        name="dream_text"
                        data-testid="dream-text-input"
                        x-model="dreamText"
                        rows="4"
                        maxlength="500"
                        placeholder="Przykład: Śniłem, że latałem nad górami i widziałem złote światło..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition"
                        :class="{
                            'border-red-500': dreamTextError,
                            'border-green-500': dreamText.length >= 10 && !dreamTextError
                        }"></textarea>

                    {{-- Character Counter --}}
                    <div class="flex justify-between items-center mt-2">
                        <p x-show="dreamTextError"
                           x-text="dreamTextError"
                           class="text-sm text-red-600"></p>
                        <p x-show="!dreamTextError"
                           class="text-sm text-gray-500 ml-auto flex items-center">
                            <span x-text="dreamText.length"></span> / 500 znaków
                            <span x-show="dreamText.length >= 10" class="text-green-600 ml-1">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </span>
                        </p>
                    </div>
                </div>

                {{-- Budget & Target Draw Date --}}
                <div class="grid md:grid-cols-2 gap-6 mb-6">
                    {{-- Budget --}}
                    <div>
                        <label for="budget" class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1.5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4z"/>
                                    <path fill-rule="evenodd" d="M8 8a2 2 0 012-2h6a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                </svg>
                                Budżet (PLN) <span class="text-red-500">*</span>
                            </span>
                        </label>
                        <input
                            type="number"
                            id="budget"
                            name="budget"
                            data-testid="budget-input"
                            x-model.number="budget"
                            :min="config.minBudget"
                            max="1000"
                            step="0.50"
                            required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition"
                            :class="{ 'border-red-500': budgetError }">
                        <p x-show="budgetError"
                           x-text="budgetError"
                           class="text-sm text-red-600 mt-1"></p>
                        <p x-show="!budgetError && budget >= config.minBudget"
                           class="text-sm text-gray-500 mt-1 flex items-center">
                            <svg class="w-4 h-4 mr-1 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 6a2 2 0 012-2h12a2 2 0 012 2v2a2 2 0 100 4v2a2 2 0 01-2 2H4a2 2 0 01-2-2v-2a2 2 0 100-4V6z"/>
                            </svg>
                            Szacowana liczba kuponów: <span x-text="estimatedCouponCount" class="font-semibold ml-1"></span>
                        </p>
                    </div>

                    {{-- Target Draw Date --}}
                    <div>
                        <label for="target-date" class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1.5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                                </svg>
                                Data losowania <span class="text-red-500">*</span>
                            </span>
                        </label>
                        <input
                            type="date"
                            id="target-date"
                            name="target_draw_date"
                            data-testid="draw-date-input"
                            x-model="targetDate"
                            :min="config.today"
                            :max="config.maxDate"
                            required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition">
                        <p class="text-sm text-gray-500 mt-1">
                            Wybierz datę w ciągu najbliższych 7 dni
                        </p>
                    </div>
                </div>

                {{-- Time Slot --}}
                <div class="mb-6">
                    <fieldset>
                        <legend class="block text-sm font-medium text-gray-700 mb-2">
                            <span class="flex items-center">
                                <svg class="w-4 h-4 mr-1.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                </svg>
                                Slot czasowy <span class="text-red-500">*</span>
                            </span>
                        </legend>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="flex items-center p-4 border-2 rounded-xl cursor-pointer transition"
                                   data-testid="time-slot-afternoon"
                                   :class="timeSlot === 'afternoon' ? 'border-amber-400 bg-gradient-to-r from-amber-50 to-amber-100' : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" name="time_slot" value="afternoon" x-model="timeSlot" class="sr-only" data-testid="time-slot-afternoon-input">
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center mr-3"
                                     :class="timeSlot === 'afternoon' ? 'bg-gradient-to-br from-amber-400 to-amber-500' : 'bg-gray-100'">
                                    <svg class="w-5 h-5" :class="timeSlot === 'afternoon' ? 'text-white' : 'text-gray-400'" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">Popołudnie</div>
                                    <div class="text-sm text-gray-500">14:00</div>
                                </div>
                            </label>
                            <label class="flex items-center p-4 border-2 rounded-xl cursor-pointer transition"
                                   data-testid="time-slot-evening"
                                   :class="timeSlot === 'evening' ? 'border-indigo-400 bg-gradient-to-r from-indigo-50 to-indigo-100' : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" name="time_slot" value="evening" x-model="timeSlot" class="sr-only" data-testid="time-slot-evening-input">
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center mr-3"
                                     :class="timeSlot === 'evening' ? 'bg-gradient-to-br from-indigo-500 to-indigo-600' : 'bg-gray-100'">
                                    <svg class="w-5 h-5" :class="timeSlot === 'evening' ? 'text-white' : 'text-gray-400'" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">Wieczór</div>
                                    <div class="text-sm text-gray-500">22:00</div>
                                </div>
                            </label>
                        </div>
                    </fieldset>
                </div>

                {{-- Submit Button --}}
                <button
                    type="submit"
                    data-testid="generate-btn"
                    :disabled="!isFormValid || loading"
                    class="w-full px-6 py-4 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 disabled:from-gray-300 disabled:to-gray-300 disabled:cursor-not-allowed text-white font-bold text-lg rounded-xl shadow-lg hover:shadow-xl transition-all duration-200">
                    <span x-show="!loading" class="flex items-center justify-center">
                        <svg class="w-6 h-6 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                        Generuj Strategię
                    </span>
                    <span x-show="loading" style="display: none;" class="flex items-center justify-center">
                        <svg class="animate-spin w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Generuję...
                    </span>
                </button>
            </form>
        </div>

        {{-- Loading State --}}
        <div x-show="loading" x-cloak class="space-y-6">
            {{-- Rotating Messages --}}
            <div class="bg-white rounded-xl shadow-md p-8 text-center">
                <svg class="animate-spin h-12 w-12 mx-auto text-blue-600 mb-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <p class="text-lg font-medium text-gray-700" x-text="currentLoadingMessage"></p>
                <p class="text-sm text-gray-500 mt-2">To może potrwać kilka sekund...</p>
            </div>

            {{-- Skeleton Screens --}}
            <x-loading-skeleton type="basket" />
            <x-loading-skeleton type="basket" />
            <x-loading-skeleton type="basket" />
        </div>

        {{-- Results Section (Desktop: Tabs, Mobile: Stacked) --}}
        <div x-show="result !== null" x-cloak id="results">
            {{-- Desktop: Horizontal Tabs --}}
            <div class="hidden md:block" x-data="{ activeTab: @js($hasVertexAi ? 'core' : 'shadow') }">
                {{-- Tab Navigation --}}
                <div class="border-b border-gray-200 mb-6">
                    <nav class="flex space-x-8" role="tablist" aria-label="Koszyki strategii">
                        @if($hasVertexAi)
                        <button @click="activeTab = 'core'"
                                :class="activeTab === 'core' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="py-4 px-1 border-b-2 font-medium text-sm transition"
                                role="tab"
                                :aria-selected="activeTab === 'core'">
                            <span class="flex items-center space-x-2">
                                <span><i class="fa-solid fa-bullseye mr-1"></i> CORE</span>
                                <span x-show="result" class="text-xs opacity-75">
                                    • <span x-text="result?.baskets?.core?.allocation_percent">20</span>%
                                    • <span x-text="result?.baskets?.core?.coupon_count">4</span> kupony
                                </span>
                            </span>
                        </button>
                        @else
                        <button disabled
                                class="py-4 px-1 border-b-2 font-medium text-sm transition opacity-50 cursor-not-allowed"
                                role="tab"
                                aria-disabled="true"
                                title="Strategia CORE wymaga konfiguracji Vertex AI">
                            <span class="flex items-center space-x-2">
                                <span class="text-gray-400"><i class="fa-solid fa-bullseye mr-1"></i> CORE</span>
                                <span class="text-xs text-gray-400">
                                    <i class="fa-solid fa-lock mr-1"></i> Wymaga Vertex AI
                                </span>
                            </span>
                        </button>
                        @endif

                        <button @click="activeTab = 'shadow'"
                                :class="activeTab === 'shadow' ? 'border-purple-600 text-purple-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="py-4 px-1 border-b-2 font-medium text-sm transition"
                                role="tab"
                                :aria-selected="activeTab === 'shadow'">
                            <span class="flex items-center space-x-2">
                                <span><i class="fa-solid fa-moon mr-1"></i> SHADOW</span>
                                <span x-show="result" class="text-xs opacity-75">
                                    • <span x-text="result?.baskets?.shadow?.allocation_percent">30</span>%
                                    • <span x-text="result?.baskets?.shadow?.coupon_count">6</span> kuponów
                                </span>
                            </span>
                        </button>

                        <button @click="activeTab = 'astro'"
                                :class="activeTab === 'astro' ? 'border-amber-500 text-amber-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                                class="py-4 px-1 border-b-2 font-medium text-sm transition"
                                role="tab"
                                :aria-selected="activeTab === 'astro'">
                            <span class="flex items-center space-x-2">
                                <span><i class="fa-solid fa-star mr-1"></i> ASTRO</span>
                                <span x-show="result" class="text-xs opacity-75">
                                    • <span x-text="result?.baskets?.astro?.allocation_percent">50</span>%
                                    • <span x-text="result?.baskets?.astro?.coupon_count">10</span> kuponów
                                </span>
                            </span>
                        </button>
                    </nav>
                </div>

                {{-- Tab Panels --}}
                <div class="space-y-6">
                    @if($hasVertexAi)
                    <div x-show="activeTab === 'core'" role="tabpanel">
                        <div x-show="result?.baskets?.core" class="bg-white rounded-xl shadow-md p-6">
                            <p class="text-gray-600">Koszyk CORE (placeholder - dane: <span x-text="result?.baskets?.core?.coupon_count"></span> kuponów)</p>
                        </div>
                    </div>
                    @else
                    <div x-show="activeTab === 'core'" role="tabpanel" x-cloak>
                        <div class="bg-gray-50 rounded-xl border-2 border-dashed border-gray-300 p-8 text-center">
                            <div class="mb-4">
                                <i class="fa-solid fa-lock text-gray-400 text-4xl"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">Strategia CORE niedostępna</h3>
                            <p class="text-gray-600 mb-4">Strategia CORE wymaga skonfigurowania Vertex AI do interpretacji snów.</p>
                            <a href="{{ route('settings.vertex-ai') }}" 
                               class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                                <i class="fa-solid fa-cog mr-2"></i>
                                Skonfiguruj Vertex AI
                            </a>
                        </div>
                    </div>
                    @endif

                    <div x-show="activeTab === 'shadow'" x-cloak role="tabpanel">
                        <div x-show="result?.baskets?.shadow" class="bg-white rounded-xl shadow-md p-6">
                            <p class="text-gray-600">Koszyk SHADOW (placeholder - dane: <span x-text="result?.baskets?.shadow?.coupon_count"></span> kuponów)</p>
                        </div>
                    </div>

                    <div x-show="activeTab === 'astro'" x-cloak role="tabpanel">
                        <div x-show="result?.baskets?.astro" class="bg-white rounded-xl shadow-md p-6">
                            <p class="text-gray-600">Koszyk ASTRO (placeholder - dane: <span x-text="result?.baskets?.astro?.coupon_count"></span> kuponów)</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mobile: Stacked Cards + Navigation Dots (placeholder) --}}
            <div class="md:hidden" x-data="basketScroller">
                {{-- Sticky Navigation Dots --}}
                <div class="flex justify-center gap-2 mb-4 sticky top-0 bg-gray-50 py-3 z-10">
                    @if($hasVertexAi)
                    <button @click="scrollToBasket(0)"
                            :class="activeBasketIndex === 0 ? 'bg-blue-600 w-8' : 'bg-gray-300 w-2'"
                            class="h-2 rounded-full transition-all"
                            aria-label="Przejdź do CORE"></button>
                    @else
                    <button disabled
                            class="h-2 w-2 rounded-full bg-gray-300 opacity-50 cursor-not-allowed"
                            aria-label="CORE niedostępne - wymaga Vertex AI"
                            title="CORE wymaga Vertex AI"></button>
                    @endif
                    <button @click="scrollToBasket(1)"
                            :class="activeBasketIndex === 1 ? 'bg-purple-600 w-8' : 'bg-gray-300 w-2'"
                            class="h-2 rounded-full transition-all"
                            aria-label="Przejdź do SHADOW"></button>
                    <button @click="scrollToBasket(2)"
                            :class="activeBasketIndex === 2 ? 'bg-amber-500 w-8' : 'bg-gray-300 w-2'"
                            class="h-2 rounded-full transition-all"
                            aria-label="Przejdź do ASTRO"></button>
                </div>

                {{-- Stacked Cards --}}
                <div class="space-y-6">
                    @if($hasVertexAi)
                    <div x-show="result?.baskets?.core" id="basket-core" class="bg-white rounded-xl shadow-md p-6">
                        <p class="text-gray-600">Koszyk CORE (mobile)</p>
                    </div>
                    @else
                    <div id="basket-core" class="bg-gray-50 rounded-xl border-2 border-dashed border-gray-300 p-6 text-center">
                        <div class="mb-3">
                            <i class="fa-solid fa-lock text-gray-400 text-3xl"></i>
                        </div>
                        <h3 class="text-base font-semibold text-gray-700 mb-1">Strategia CORE niedostępna</h3>
                        <p class="text-sm text-gray-600 mb-3">Wymaga konfiguracji Vertex AI</p>
                        <a href="{{ route('settings.vertex-ai') }}" 
                           class="inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                            <i class="fa-solid fa-cog mr-1.5 text-xs"></i>
                            Skonfiguruj
                        </a>
                    </div>
                    @endif
                    <div x-show="result?.baskets?.shadow" id="basket-shadow" class="bg-white rounded-xl shadow-md p-6">
                        <p class="text-gray-600">Koszyk SHADOW (mobile)</p>
                    </div>
                    <div x-show="result?.baskets?.astro" id="basket-astro" class="bg-white rounded-xl shadow-md p-6">
                        <p class="text-gray-600">Koszyk ASTRO (mobile)</p>
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="mt-8 flex flex-col md:flex-row gap-4 justify-center">
                <button @click="resetForm"
                        class="px-6 py-3 bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 rounded-lg font-medium transition">
                    <i class="fa-solid fa-rotate-right mr-2"></i>Generuj Ponownie
                </button>
                <a x-bind:href="`/history/${result?.id}`"
                   class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium text-center transition">
                    <i class="fa-solid fa-clipboard-list mr-2"></i>Zobacz Szczegóły Sesji
                </a>
            </div>
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && result === null && !isFirstLoad" x-cloak class="bg-white rounded-xl shadow-md p-12 text-center">
            <div class="text-6xl mb-4"><i class="fa-solid fa-dice text-gray-400"></i></div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Wypełnij formularz, aby rozpocząć</h3>
            <p class="text-gray-600">
                System wygeneruje dla Ciebie strategię kuponów w 3 koszykach: CORE (ML), SHADOW (statystyka), ASTRO (numerologia)
            </p>
        </div>
    </div>
</div>
@endsection
