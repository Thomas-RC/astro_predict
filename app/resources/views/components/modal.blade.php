@props([
    'name' => 'modal',
    'title' => '',
    'maxWidth' => 'lg'
])

@php
$maxWidthClasses = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth] ?? 'sm:max-w-lg';
@endphp

{{-- Modal Backdrop & Container --}}
<div x-show="showModal"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto"
     aria-labelledby="modal-title-{{ $name }}"
     role="dialog"
     aria-modal="true">

    {{-- Backdrop --}}
    <div x-show="showModal"
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"
         @click="closeDeleteModal()"
         aria-hidden="true">
    </div>

    {{-- Modal Panel Container --}}
    <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
        {{-- Modal Panel --}}
        <div x-show="showModal"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             @keydown.escape.window="closeDeleteModal()"
             class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full {{ $maxWidthClasses }}">

            {{-- Modal Header --}}
            @if($title)
            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                <h3 class="text-lg font-semibold leading-6 text-gray-900" id="modal-title-{{ $name }}">
                    {{ $title }}
                </h3>
            </div>
            @endif

            {{-- Modal Content --}}
            <div class="bg-white px-4 pb-4 {{ $title ? '' : 'pt-5' }} sm:px-6 sm:pb-4 {{ $title ? '' : 'sm:pt-6' }}">
                {{ $slot }}
            </div>

            {{-- Modal Footer --}}
            @if(isset($footer))
            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                {{ $footer }}
            </div>
            @endif
        </div>
    </div>
</div>
