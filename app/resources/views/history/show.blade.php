@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Back Link --}}
    <div class="mb-4">
        <a href="{{ route('history.index') }}"
           class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 transition">
            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd"/>
            </svg>
            Powrót do historii
        </a>
    </div>

    {{-- Header Section --}}
    <x-session-header
        :session="$session"
        :draw-result="$drawResult"
    />

    {{-- Draw Result (if verified) --}}
    @if($drawResult)
        <x-draw-result
            :numbers="$drawResult"
            :date="$session->target_draw_date"
            :slot="$session->target_time_slot"
        />
    @endif

    {{-- Baskets Section --}}
    <div x-data="sessionDetail({{ $session->id }}, @js($baskets))"
         class="mt-8">

        {{-- Desktop: Tabs --}}
        <div class="hidden md:block">
            @include('history.partials.desktop-tabs')
        </div>

        {{-- Mobile: Stacked Cards --}}
        <div class="md:hidden">
            @include('history.partials.mobile-cards')
        </div>

        {{-- Delete Modal --}}
        <x-modal name="delete-session" title="Potwierdź usunięcie" max-width="md">
            <p class="text-gray-700">
                Czy na pewno chcesz usunąć tę sesję?
                Wszystkie powiązane kupony zostaną usunięte.
                <strong>Tej operacji nie można cofnąć.</strong>
            </p>

            <x-slot:footer>
                <button @click="$dispatch('close-modal', 'delete-session')"
                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                    Anuluj
                </button>
                <button @click="confirmDelete()"
                        :disabled="deleting"
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 disabled:opacity-50 transition">
                    <span x-show="!deleting">Usuń sesję</span>
                    <span x-show="deleting" class="flex items-center">
                        <svg class="animate-spin h-4 w-4 mr-2" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Usuwanie...
                    </span>
                </button>
            </x-slot:footer>
        </x-modal>
    </div>
</div>
@endsection
