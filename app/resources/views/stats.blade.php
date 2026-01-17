@extends('layouts.app')

@section('content')
<div class="space-y-8">
    {{-- Error Alert --}}
    @if(isset($error) && $error)
        <div class="bg-red-50 border-l-4 border-red-500 p-4" role="alert">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700">{{ $error }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-purple-600 rounded-xl flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 md:text-3xl">Statystyki</h1>
                <p class="text-sm text-gray-500">
                    Podsumowanie skuteczności Twoich strategii
                </p>
            </div>
        </div>

        @if($stats['period']['from'])
            <div class="inline-flex self-start items-center px-3 py-1.5 bg-gradient-to-r from-blue-50 to-purple-50 text-purple-700 rounded-lg text-sm font-medium border border-purple-200">
                <svg class="w-4 h-4 mr-1.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd" />
                </svg>
                {{ \Carbon\Carbon::parse($stats['period']['from'])->format('d.m.Y') }}
                -
                {{ \Carbon\Carbon::parse($stats['period']['to'])->format('d.m.Y') }}
            </div>
        @endif
    </div>

    {{-- Content based on data availability --}}
    @if($stats['total_sessions'] === 0)
        {{-- Empty State --}}
        <div class="text-center py-12 bg-white rounded-xl shadow-md border border-gray-100">
            <div class="w-16 h-16 mx-auto bg-gradient-to-br from-gray-100 to-gray-200 rounded-xl flex items-center justify-center mb-4">
                <svg class="h-8 w-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900">Brak statystyk</h3>
            <p class="mt-2 text-sm text-gray-500 max-w-sm mx-auto">
                Wygeneruj swoją pierwszą strategię, aby zobaczyć statystyki skuteczności.
            </p>
            <div class="mt-6">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white text-sm font-medium rounded-lg shadow-lg hover:shadow-xl transition-all">
                    <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    Generuj strategię
                </a>
            </div>
        </div>
    @else
        {{-- Overview Cards --}}
        <section aria-labelledby="overview-heading">
            <h2 id="overview-heading" class="sr-only">Przegląd statystyk</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 md:gap-6">
                <x-stat-card
                    label="Sesje"
                    :value="$stats['total_sessions']"
                    icon="chart"
                    color="blue"
                />

                <x-stat-card
                    label="Kupony"
                    :value="$stats['total_coupons']"
                    icon="ticket"
                    color="purple"
                />

                <x-stat-card
                    label="Trafienia"
                    :value="$stats['total_hits']"
                    icon="target"
                    color="green"
                />
            </div>
        </section>

        {{-- Strategy Breakdown --}}
        <section aria-labelledby="strategy-heading" class="space-y-4">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11.707 4.707a1 1 0 00-1.414-1.414L10 9.586 8.707 8.293a1 1 0 00-1.414 0l-2 2a1 1 0 101.414 1.414L8 10.414l1.293 1.293a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <h2 id="strategy-heading" class="text-xl font-bold text-gray-900">
                    Skuteczność per strategia
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 lg:gap-6">
                <x-strategy-breakdown
                    strategy="core"
                    :data="$stats['by_strategy']['core']"
                />

                <x-strategy-breakdown
                    strategy="shadow"
                    :data="$stats['by_strategy']['shadow']"
                />

                <x-strategy-breakdown
                    strategy="astro"
                    :data="$stats['by_strategy']['astro']"
                />
            </div>
        </section>
    @endif
</div>
@endsection
