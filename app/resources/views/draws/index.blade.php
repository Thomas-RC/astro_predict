@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('title', 'Historia Losowań Multi Multi - Asystent Gier Liczbowych')
@section('metaDescription', 'Pełna historia losowań Multi Multi z wynikami. Sprawdź archiwalne wyniki losowań, filtruj po datach i slotach czasowych.')
@section('ogTitle', 'Historia Losowań Multi Multi')
@section('ogDescription', 'Przeglądaj historię losowań Multi Multi. Dostęp do archiwalnych wyników z możliwością filtrowania.')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-7xl">
    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Historia Losowań</h1>
        <p class="text-gray-600 mt-2">
            Pełna historia losowań Multi Multi z wynikami.
        </p>
    </div>

    {{-- Latest Draw Banner (Sticky) --}}
    @if($latestDraw)
        <x-latest-draw-banner :draw="$latestDraw" />
    @endif

    {{-- Filters Section --}}
    @include('draws.partials.filters')

    {{-- Draws List --}}
    <div class="space-y-4 mt-6">
        @forelse($draws as $draw)
            <x-draw-card :draw="$draw" />
        @empty
            {{-- Empty State --}}
            <div class="text-center py-12 bg-white rounded-lg shadow-md">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">Brak losowań</h3>
                <p class="mt-1 text-sm text-gray-500">
                    @if(request()->anyFilled(['from', 'to', 'time_slot']))
                        Nie znaleziono losowań spełniających podane kryteria.
                        <a href="{{ route('draws.index') }}" class="text-blue-600 hover:text-blue-800 underline">
                            Wyczyść filtry
                        </a>
                    @else
                        Historia losowań jest pusta.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($draws->hasPages())
        <div class="mt-8">
            {{ $draws->links() }}
        </div>
    @endif

    {{-- Results Summary --}}
    @if($draws->total() > 0)
        <div class="mt-4 text-center text-sm text-gray-500">
            Wyświetlono {{ $draws->firstItem() }}-{{ $draws->lastItem() }} z {{ $draws->total() }} losowań
        </div>
    @endif
</div>
@endsection
