@extends('layouts.guest')

@section('content')
<div class="min-h-screen">
    {{-- Hero Section --}}
    <section class="relative bg-gradient-to-br from-blue-50 to-purple-50 py-20 md:py-32">
        <div class="container mx-auto px-4 max-w-6xl">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                {{-- Left Column: Text Content --}}
                <div>
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                        Inteligentny Asystent<br>
                        <span class="bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                            Gier Liczbowych
                        </span>
                    </h1>

                    <p class="text-lg md:text-xl text-gray-700 mb-8 leading-relaxed">
                        Łączymy analizę statystyczną z AI, interpretację snów i numerologię,
                        aby pomóc Ci w wyborze liczb do gry Multi Multi.
                    </p>

                    {{-- CTA Button --}}
                    <a href="{{ route('auth.google.redirect') }}"
                       class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-semibold rounded-lg shadow-lg hover:shadow-xl transition-all duration-200 transform hover:-translate-y-1">
                        <svg class="w-6 h-6 mr-3" viewBox="0 0 24 24">
                            <path fill="currentColor" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="currentColor" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="currentColor" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                            <path fill="currentColor" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                        </svg>
                        Zaloguj się przez Google
                    </a>

                    {{-- Social Proof --}}
                    <div class="mt-8 flex items-center text-sm text-gray-600">
                        <div class="flex -space-x-2 mr-3">
                            <div class="w-8 h-8 rounded-full bg-blue-500 border-2 border-white"></div>
                            <div class="w-8 h-8 rounded-full bg-purple-500 border-2 border-white"></div>
                            <div class="w-8 h-8 rounded-full bg-indigo-500 border-2 border-white"></div>
                        </div>
                        <span>
                            <strong class="text-gray-900">{{ $userCount > 0 ? number_format($userCount) : 'Wielu' }}+</strong> użytkowników,
                            <strong class="text-gray-900">{{ $sessionCount > 0 ? number_format($sessionCount) : 'Wiele' }}+</strong> wygenerowanych strategii
                        </span>
                    </div>
                </div>

                {{-- Right Column: Illustration/Demo --}}
                <div class="hidden md:block">
                    <div class="bg-white rounded-3xl p-8 border-2 border-indigo-200 shadow-2xl">
                        {{-- Header --}}
                        <div class="mb-8">
                            <div class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full shadow-md">
                                <div class="w-2 h-2 bg-white rounded-full animate-pulse"></div>
                                <span class="text-sm font-semibold text-white">Live Preview</span>
                            </div>
                        </div>

                        {{-- Strategy Cards --}}
                        <div class="space-y-4 mb-8">
                            {{-- CORE --}}
                            <div class="bg-white rounded-xl p-4 shadow-md border border-blue-200 hover:shadow-lg transition-shadow">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center shadow-lg bg-gradient-to-br from-blue-500 to-blue-700">
                                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="text-sm font-semibold text-gray-900">CORE Strategy</h4>
                                        <p class="text-xs text-gray-500">ML + AI Analysis</p>
                                    </div>
                                    <span class="text-lg font-bold text-blue-600">87%</span>
                                </div>
                                <div class="h-2 bg-blue-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-blue-600" style="width: 87%;"></div>
                                </div>
                            </div>

                            {{-- SHADOW --}}
                            <div class="bg-white rounded-xl p-4 shadow-md border border-purple-200 hover:shadow-lg transition-shadow">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center shadow-lg bg-gradient-to-br from-purple-500 to-purple-700">
                                        <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="text-sm font-semibold text-gray-900">SHADOW Strategy</h4>
                                        <p class="text-xs text-gray-500">Cold Numbers</p>
                                    </div>
                                    <span class="text-lg font-bold text-purple-600">73%</span>
                                </div>
                                <div class="h-2 bg-purple-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-purple-500 to-purple-600" style="width: 73%;"></div>
                                </div>
                            </div>

                            {{-- ASTRO --}}
                            <div class="bg-white rounded-xl p-4 shadow-md border border-amber-200 hover:shadow-lg transition-shadow">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center shadow-lg bg-gradient-to-br from-amber-500 to-amber-600">
                                        <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <h4 class="text-sm font-semibold text-gray-900">ASTRO Strategy</h4>
                                        <p class="text-xs text-gray-500">Numerology</p>
                                    </div>
                                    <span class="text-lg font-bold text-amber-600">92%</span>
                                </div>
                                <div class="h-2 bg-amber-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-amber-600" style="width: 92%;"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Numbers --}}
                        <div class="bg-white rounded-xl p-6 shadow-md border border-gray-200">
                            <h5 class="text-sm font-semibold text-gray-900 mb-4 text-center">Recommended Numbers</h5>
                            <div class="flex gap-2 justify-center flex-wrap">
                                @php
                                    $demoNumbers = [12, 23, 45, 67, 78];
                                @endphp
                                @foreach($demoNumbers as $number)
                                    <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white font-bold text-base shadow-md hover:scale-110 transition-transform bg-gradient-to-br from-blue-600 to-purple-600">
                                        {{ $number }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features Section --}}
    <section class="py-20 bg-white">
        <div class="container mx-auto px-4 max-w-6xl">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                    Trzy Strategie w Jednej Aplikacji
                </h2>
                <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                    Rozłóż ryzyko i zwiększ swoje szanse dzięki zbalansowanemu podejściu
                </p>
            </div>

            <div class="grid md:grid-cols-3 gap-8">
                {{-- CORE Strategy --}}
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-8 border-2 border-blue-200 hover:border-blue-400 transition-all duration-200 hover:shadow-xl">
                    <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-700 rounded-xl flex items-center justify-center shadow-lg mb-4">
                        <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12zm0-2a4 4 0 100-8 4 4 0 000 8zm0-2a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-3">
                        CORE
                        <span class="text-sm font-normal text-blue-600 ml-2">20% budżetu</span>
                    </h3>
                    <p class="text-gray-700 mb-4 leading-relaxed">
                        Połączenie modelu ML (analiza 10 lat historii losowań)
                        z AI (Gemini) - interpretacja snów i analiza statystyczna.
                        Twarde dane + inteligencja AI. <strong class="text-blue-700">Wymaga konfiguracji Vertex AI.</strong>
                    </p>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Neural network (MLP) w Rust</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>AI generuje 30-50% kuponów (z snem lub bez)</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-blue-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Confidence score dla każdego kuponu</span>
                        </li>
                    </ul>
                </div>

                {{-- SHADOW Strategy --}}
                <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-8 border-2 border-purple-200 hover:border-purple-400 transition-all duration-200 hover:shadow-xl">
                    <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-purple-700 rounded-xl flex items-center justify-center shadow-lg mb-4">
                        <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-3">
                        SHADOW
                        <span class="text-sm font-normal text-purple-600 ml-2">30% budżetu</span>
                    </h3>
                    <p class="text-gray-700 mb-4 leading-relaxed">
                        Strategia kontrariańska oparta na liczbach "zimnych"
                        (rzadko wypadających). Mean reversion i anomalie statystyczne.
                    </p>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-purple-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Identyfikacja liczb "zapomnianych"</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-purple-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Wykrywanie odchyleń od normy</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-purple-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Strategia długoterminowa</span>
                        </li>
                    </ul>
                </div>

                {{-- ASTRO Strategy --}}
                <div class="bg-gradient-to-br from-amber-50 to-amber-100 rounded-xl p-8 border-2 border-amber-200 hover:border-amber-400 transition-all duration-200 hover:shadow-xl">
                    <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center shadow-lg mb-4">
                        <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-3">
                        ASTRO
                        <span class="text-sm font-normal text-amber-600 ml-2">50% budżetu</span>
                    </h3>
                    <p class="text-gray-700 mb-4 leading-relaxed">
                        Spersonalizowane liczby oparte na Twojej dacie urodzenia.
                        Numerologia, Liczba Drogi Życia i szczęśliwe liczby zodiaku.
                    </p>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-amber-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Obliczanie Liczby Drogi Życia</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-amber-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>Szczęśliwe liczby znaku zodiaku</span>
                        </li>
                        <li class="flex items-start">
                            <svg class="w-5 h-5 text-amber-600 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                            </svg>
                            <span>100% deterministyczne (powtarzalne)</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ Section (Alpine Island) --}}
    <section class="py-20 bg-gray-50">
        <div class="container mx-auto px-4 max-w-4xl">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">
                    Często Zadawane Pytania
                </h2>
            </div>

            <div x-data="faqAccordion" class="space-y-4">
                @foreach([
                    [
                        'q' => 'Czy aplikacja automatycznie kupuje kupony?',
                        'a' => 'Nie. W fazie MVP aplikacja generuje zalecenia liczb, ale nie integruje się z systemem zakupu. Musisz manualnie wpisać liczby na stronie loterii.'
                    ],
                    [
                        'q' => 'Jak działa model ML?',
                        'a' => 'Neural network (MLP) trenowany na 10 latach historii losowań Multi Multi. Model analizuje ~90 cech (one-hot encoding liczb, dzień tygodnia, slot czasowy) i zwraca ranking prawdopodobieństwa dla liczb 1-80.'
                    ],
                    [
                        'q' => 'Czy muszę opisywać sny?',
                        'a' => 'Nie. Opis snu jest opcjonalny. Strategia CORE wymaga skonfigurowania Vertex AI. Jeśli podasz opis snu, AI zinterpretuje symbolikę i wybierze liczby pasujące do Twojego snu. Bez opisu snu AI i tak działa - generuje kombinacje na podstawie analizy statystycznej top-20 liczb ML. Około 30-50% kuponów CORE jest generowanych przez AI (z snem lub bez), reszta bazuje na wynikach ML.'
                    ],
                    [
                        'q' => 'Czy mogę usunąć swoje dane?',
                        'a' => 'Tak. W ustawieniach profilu możesz usunąć konto (zgodnie z RODO). Wszystkie Twoje dane osobowe zostaną zanonimizowane.'
                    ],
                    [
                        'q' => 'Jaki jest minimalny budżet?',
                        'a' => '7.50 PLN (3 kupony × 2.50 PLN). System automatycznie rozdziela budżet na trzy koszyki: CORE (20%), SHADOW (30%), ASTRO (50%).'
                    ]
                ] as $index => $faq)
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                        <button @click="toggle({{ $index }})"
                                class="w-full px-6 py-4 flex items-center justify-between text-left hover:bg-gray-50 transition">
                            <span class="font-medium text-gray-900">{{ $faq['q'] }}</span>
                            <svg :class="{ 'rotate-180': activeIndex === {{ $index }} }"
                                 class="w-5 h-5 text-gray-500 transition-transform"
                                 fill="currentColor"
                                 viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/>
                            </svg>
                        </button>
                        <div x-show="activeIndex === {{ $index }}"
                             x-collapse
                             class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                            <p class="text-gray-700 leading-relaxed">{{ $faq['a'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Final CTA --}}
    <section class="py-20 bg-gradient-to-r from-blue-600 to-purple-600">
        <div class="container mx-auto px-4 max-w-4xl text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">
                Gotowy na Inteligentną Strategię?
            </h2>
            <p class="text-xl text-blue-100 mb-8">
                Dołącz do {{ $userCount > 0 ? number_format($userCount) : 'wielu' }}+ użytkowników już dziś
            </p>
            <a href="{{ route('auth.google.redirect') }}"
               class="inline-flex items-center px-8 py-4 bg-white hover:bg-gray-100 text-indigo-600 font-semibold rounded-lg shadow-xl hover:shadow-2xl transition-all duration-200 transform hover:-translate-y-1">
                <svg class="w-6 h-6 mr-3" viewBox="0 0 24 24">
                    <path fill="currentColor" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="currentColor" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="currentColor" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                    <path fill="currentColor" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                </svg>
                Zaloguj się przez Google
            </a>
        </div>
    </section>
</div>
@endsection
