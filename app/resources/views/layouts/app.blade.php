<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Asystent Gier Liczbowych' }}</title>

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 pb-16 md:pb-0 antialiased">
    {{-- Toast Container (global) --}}
    <x-toast-container />

    {{-- Top Navigation (desktop) --}}
    <x-navigation.top-nav class="hidden md:block" />

    {{-- Main Content --}}
    <main class="container mx-auto px-4 py-6 max-w-7xl" id="main-content">
        @yield('content')
    </main>

    {{-- Bottom Navigation (mobile) --}}
    <x-navigation.bottom-nav class="md:hidden" />
</body>
</html>
