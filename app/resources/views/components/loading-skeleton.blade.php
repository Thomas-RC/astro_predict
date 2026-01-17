@props(['type' => 'basket'])

@if($type === 'basket')
    {{-- Skeleton for basket card (used during session generation) --}}
    <div class="bg-white rounded-xl shadow-md p-6 animate-pulse" role="status" aria-label="Ładowanie...">
        {{-- Header skeleton --}}
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center space-x-2">
                <div class="h-6 bg-gray-300 rounded w-8"></div>
                <div class="h-6 bg-gray-300 rounded w-24"></div>
            </div>
            <div class="flex space-x-2">
                <div class="h-6 bg-gray-300 rounded w-12"></div>
                <div class="h-6 bg-gray-300 rounded w-16"></div>
            </div>
        </div>

        {{-- Coupons skeleton --}}
        <div class="space-y-4">
            @for($i = 0; $i < 3; $i++)
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex gap-2 mb-2">
                        @for($j = 0; $j < 5; $j++)
                            <div class="w-12 h-12 bg-gray-300 rounded-full"></div>
                        @endfor
                    </div>
                    <div class="h-4 bg-gray-200 rounded w-32"></div>
                </div>
            @endfor
        </div>

        {{-- Explanation skeleton --}}
        <div class="mt-4">
            <div class="h-4 bg-gray-200 rounded w-40 mb-2"></div>
            <div class="h-3 bg-gray-200 rounded w-full"></div>
            <div class="h-3 bg-gray-200 rounded w-5/6 mt-1"></div>
        </div>

        {{-- Screen reader text --}}
        <span class="sr-only">Ładowanie koszyka strategii...</span>
    </div>

@elseif($type === 'card')
    {{-- Skeleton for generic card --}}
    <div class="bg-white rounded-xl shadow-md p-6 animate-pulse" role="status" aria-label="Ładowanie...">
        <div class="h-6 bg-gray-300 rounded w-48 mb-4"></div>
        <div class="space-y-2">
            <div class="h-4 bg-gray-200 rounded w-full"></div>
            <div class="h-4 bg-gray-200 rounded w-5/6"></div>
            <div class="h-4 bg-gray-200 rounded w-4/6"></div>
        </div>
        <span class="sr-only">Ładowanie...</span>
    </div>

@elseif($type === 'list')
    {{-- Skeleton for list item --}}
    <div class="bg-white rounded-lg shadow p-4 animate-pulse" role="status" aria-label="Ładowanie...">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 bg-gray-300 rounded-full"></div>
            <div class="flex-1 space-y-2">
                <div class="h-4 bg-gray-300 rounded w-3/4"></div>
                <div class="h-3 bg-gray-200 rounded w-1/2"></div>
            </div>
        </div>
        <span class="sr-only">Ładowanie elementu listy...</span>
    </div>

@elseif($type === 'session-card')
    {{-- Skeleton for session history card --}}
    <div class="bg-white rounded-xl shadow-md p-5 md:p-6 animate-pulse" role="status" aria-label="Ładowanie sesji...">
        {{-- Header: Date & Status Badge --}}
        <div class="flex items-start justify-between mb-4">
            <div>
                <div class="h-3 bg-gray-200 rounded w-20 mb-2"></div>
                <div class="h-6 bg-gray-300 rounded w-24"></div>
            </div>
            <div class="h-6 bg-gray-200 rounded-full w-20"></div>
        </div>

        {{-- Stats --}}
        <div class="space-y-2 mb-5">
            <div class="flex items-center">
                <div class="w-4 h-4 bg-gray-200 rounded mr-2"></div>
                <div class="h-4 bg-gray-200 rounded w-28"></div>
            </div>
            <div class="flex items-center">
                <div class="w-4 h-4 bg-gray-200 rounded mr-2"></div>
                <div class="h-4 bg-gray-200 rounded w-36"></div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-2">
            <div class="flex-1 h-10 bg-gray-300 rounded-lg"></div>
            <div class="w-10 h-10 bg-gray-200 rounded-lg"></div>
        </div>

        <span class="sr-only">Ładowanie sesji...</span>
    </div>
@endif
