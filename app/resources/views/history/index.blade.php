@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto">
    {{-- Page Header --}}
    <header class="mb-6">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-purple-600 rounded-xl flex items-center justify-center shadow-lg">
                <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900">Historia Sesji</h1>
                <p class="text-sm text-gray-500">
                    Przeglądaj swoje wygenerowane strategie i sprawdzaj trafienia.
                </p>
            </div>
        </div>
    </header>

    {{-- History Container (Alpine Component) --}}
    <div x-data="sessionHistory">
        {{-- Loading State (Initial) --}}
        <div x-show="loading && sessions.length === 0"
             class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
            <x-loading-skeleton type="session-card" />
            <x-loading-skeleton type="session-card" />
            <x-loading-skeleton type="session-card" />
        </div>

        {{-- Empty State --}}
        <div x-show="!loading && sessions.length === 0"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="text-center py-12 bg-white rounded-xl shadow-md">
            <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <h3 class="mt-4 text-lg font-semibold text-gray-900">Brak sesji</h3>
            <p class="mt-2 text-sm text-gray-500 max-w-sm mx-auto">
                Nie masz jeszcze wygenerowanych strategii. Rozpocznij od stworzenia swojej pierwszej sesji.
            </p>
            <div class="mt-6">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white text-sm font-medium rounded-lg shadow-lg hover:shadow-xl transition-all">
                    <svg class="w-5 h-5 mr-2 -ml-1" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    Generuj strategię
                </a>
            </div>
        </div>

        {{-- Sessions Grid --}}
        <div x-show="sessions.length > 0"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">

            <template x-for="session in sessions" :key="session.id">
                {{-- Session Card --}}
                <article class="bg-white rounded-xl shadow-md p-5 md:p-6 hover:shadow-lg transition-shadow duration-200"
                         data-testid="session-card"
                         :data-session-id="session.id"
                         :data-status="session.status">
                    {{-- Header: Date & Status Badge --}}
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <time class="text-xs text-gray-500" x-text="formatDate(session.created_at)"></time>
                            <p class="text-lg font-bold text-gray-900 mt-1">
                                <span x-text="session.budget"></span> PLN
                            </p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium"
                              :class="getStatusClasses(session)"
                              x-text="getStatusLabel(session)">
                        </span>
                    </div>

                    {{-- Stats --}}
                    <div class="space-y-2 mb-5">
                        {{-- Coupon count --}}
                        <div class="flex items-center text-sm text-gray-600">
                            <svg class="w-4 h-4 mr-2 text-gray-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/>
                            </svg>
                            <span x-text="getCouponCountText(session.coupon_count)"></span>
                        </div>

                        {{-- Target draw --}}
                        <div class="flex items-center text-sm text-gray-600">
                            <svg class="w-4 h-4 mr-2 text-gray-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                            </svg>
                            <span x-text="formatTargetDraw(session.target_draw)"></span>
                        </div>

                        {{-- Hits count (only for verified sessions) --}}
                        <template x-if="session.status === 'verified'">
                            <div class="flex items-center text-sm"
                                 :class="session.hit_summary.total_hits > 0 ? 'text-green-600' : 'text-gray-500'">
                                <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <template x-if="session.hit_summary.total_hits > 0">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </template>
                                    <template x-if="session.hit_summary.total_hits === 0">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                    </template>
                                </svg>
                                <span x-text="getHitsText(session.hit_summary)"></span>
                            </div>
                        </template>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-2">
                        <a :href="`/history/${session.id}`"
                           class="flex-1 text-center px-4 py-2.5 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white text-sm font-medium rounded-lg shadow-md hover:shadow-lg transition-all">
                            <span class="flex items-center justify-center">
                                <svg class="w-4 h-4 mr-1.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/>
                                    <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/>
                                </svg>
                                Szczegóły
                            </span>
                        </a>
                        <button @click="openDeleteModal(session)"
                                type="button"
                                class="p-2.5 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors"
                                aria-label="Usuń sesję">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>
                </article>
            </template>
        </div>

        {{-- Load More Button --}}
        <div x-show="sessions.length > 0 && currentPage < lastPage"
             x-cloak
             class="mt-8 text-center">
            <button @click="loadMore()"
                    :disabled="loading"
                    type="button"
                    class="inline-flex items-center justify-center px-6 py-3 border border-gray-300 shadow-sm text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors min-w-[180px]">
                <template x-if="!loading">
                    <span>Załaduj więcej</span>
                </template>
                <template x-if="loading">
                    <span class="flex items-center">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Ładowanie...
                    </span>
                </template>
            </button>
        </div>

        {{-- End of List Indicator --}}
        <div x-show="sessions.length > 0 && currentPage >= lastPage && !loading"
             x-cloak
             class="mt-8 text-center text-sm text-gray-500">
            <p>To wszystkie Twoje sesje</p>
        </div>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="delete-session" title="Potwierdź usunięcie" max-width="md">
            <div class="text-center sm:text-left">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10 mb-4">
                    <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <p class="text-sm text-gray-600">
                    Czy na pewno chcesz usunąć tę sesję? Wszystkie powiązane kupony zostaną usunięte. Ta operacja jest nieodwracalna.
                </p>
            </div>

            <x-slot:footer>
                <button @click="closeDeleteModal()"
                        type="button"
                        class="w-full sm:w-auto px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 transition-colors">
                    Anuluj
                </button>
                <button @click="confirmDelete()"
                        :disabled="deleting"
                        type="button"
                        class="w-full sm:w-auto sm:ml-3 mt-3 sm:mt-0 px-4 py-2 bg-red-600 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                    <span x-show="!deleting">Usuń sesję</span>
                    <span x-show="deleting" class="flex items-center justify-center">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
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
