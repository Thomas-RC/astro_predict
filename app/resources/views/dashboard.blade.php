@extends('layouts.app', ['title' => 'Generator Strategii'])

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Page Header --}}
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Generator Strategii</h1>
        <p class="text-gray-600 mt-2">
            Stwórz spersonalizowaną strategię kuponów Multi Multi w oparciu o ML, AI i numerologię
        </p>
    </div>

    {{-- Main Alpine Component --}}
    <div x-data="sessionGenerator({
            minBudget: {{ $minBudget }},
            couponPrice: {{ $couponPrice }},
            today: '{{ $today }}',
            maxDate: '{{ $maxDate }}'
        })">

        {{-- Form Card --}}
        <div x-show="result === null && !loading" class="bg-white rounded-xl shadow-md p-6 md:p-8 mb-8">
            <form @submit.prevent="generateSession">
                {{-- Dream Text --}}
                <div class="mb-6">
                    <label for="dream-text" class="block text-sm font-medium text-gray-700 mb-2">
                        Opisz swój sen (opcjonalnie)
                    </label>
                    <textarea
                        id="dream-text"
                        x-model="dreamText"
                        rows="4"
                        maxlength="500"
                        placeholder="Przykład: Śniłem, że latałem nad górami i widziałem złote światło..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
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
                           class="text-sm text-gray-500 ml-auto">
                            <span x-text="dreamText.length"></span> / 500 znaków
                            <span x-show="dreamText.length >= 10" class="text-green-600 ml-1"><i class="fa-solid fa-check"></i></span>
                        </p>
                    </div>
                </div>

                {{-- Budget & Target Draw Date --}}
                <div class="grid md:grid-cols-2 gap-6 mb-6">
                    {{-- Budget --}}
                    <div>
                        <label for="budget" class="block text-sm font-medium text-gray-700 mb-2">
                            Budżet (PLN) <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="number"
                            id="budget"
                            x-model.number="budget"
                            :min="config.minBudget"
                            max="1000"
                            step="0.50"
                            required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                            :class="{ 'border-red-500': budgetError }">
                        <p x-show="budgetError"
                           x-text="budgetError"
                           class="text-sm text-red-600 mt-1"></p>
                        <p x-show="!budgetError && budget >= config.minBudget"
                           class="text-sm text-gray-600 mt-1">
                            Szacowana liczba kuponów: <span x-text="estimatedCouponCount" class="font-semibold"></span>
                        </p>
                    </div>

                    {{-- Target Draw Date --}}
                    <div>
                        <label for="target-date" class="block text-sm font-medium text-gray-700 mb-2">
                            Data losowania <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="date"
                            id="target-date"
                            x-model="targetDate"
                            :min="config.today"
                            :max="config.maxDate"
                            required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <p class="text-sm text-gray-600 mt-1">
                            Wybierz datę w ciągu najbliższych 7 dni
                        </p>
                    </div>
                </div>

                {{-- Time Slot --}}
                <div class="mb-6">
                    <fieldset>
                        <legend class="block text-sm font-medium text-gray-700 mb-2">
                            Slot czasowy <span class="text-red-500">*</span>
                        </legend>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition"
                                   :class="timeSlot === 'afternoon' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" name="time_slot" value="afternoon" x-model="timeSlot" class="mr-3">
                                <div>
                                    <div class="font-medium text-gray-900">Popołudnie</div>
                                    <div class="text-sm text-gray-600">14:00</div>
                                </div>
                            </label>
                            <label class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition"
                                   :class="timeSlot === 'evening' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-gray-300'">
                                <input type="radio" name="time_slot" value="evening" x-model="timeSlot" class="mr-3">
                                <div>
                                    <div class="font-medium text-gray-900">Wieczór</div>
                                    <div class="text-sm text-gray-600">22:00</div>
                                </div>
                            </label>
                        </div>
                    </fieldset>
                </div>

                {{-- Submit Button --}}
                <button
                    type="submit"
                    :disabled="!isFormValid || loading"
                    class="w-full px-6 py-4 bg-gradient-to-r from-blue-600 via-purple-600 to-amber-600 hover:from-blue-700 hover:via-purple-700 hover:to-amber-700 disabled:from-gray-300 disabled:via-gray-300 disabled:to-gray-300 disabled:cursor-not-allowed text-white font-bold text-lg rounded-lg shadow-lg hover:shadow-xl transition-all duration-200">
                    <span x-show="!loading"><i class="fa-solid fa-bullseye mr-2"></i>Generuj Strategię</span>
                    <span x-show="loading" style="display: none;">
                        <svg class="animate-spin inline-block w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24">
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
            <div class="hidden md:block" x-data="{ activeTab: 'core' }">
                {{-- Tab Navigation --}}
                <div class="border-b border-gray-200 mb-6">
                    <nav class="flex space-x-8" role="tablist" aria-label="Koszyki strategii">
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
                    <div x-show="activeTab === 'core'" role="tabpanel">
                        <div x-show="result?.baskets?.core" class="bg-white rounded-xl shadow-md p-6">
                            <p class="text-gray-600">Koszyk CORE (placeholder - dane: <span x-text="result?.baskets?.core?.coupon_count"></span> kuponów)</p>
                        </div>
                    </div>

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
                    <button @click="scrollToBasket(0)"
                            :class="activeBasketIndex === 0 ? 'bg-blue-600 w-8' : 'bg-gray-300 w-2'"
                            class="h-2 rounded-full transition-all"
                            aria-label="Przejdź do CORE"></button>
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
                    <div x-show="result?.baskets?.core" id="basket-core" class="bg-white rounded-xl shadow-md p-6">
                        <p class="text-gray-600">Koszyk CORE (mobile)</p>
                    </div>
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
