<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- SEO Meta Tags --}}
    <meta name="description" content="@yield('metaDescription', $metaDescription ?? 'Inteligentny Asystent Gier Liczbowych łączy analizę ML, interpretację snów przez AI (Gemini) i numerologię. Wybieraj liczby do Multi Multi z naukowym podejściem.')">
    <meta name="keywords" content="Multi Multi, loteria, liczby, AI, machine learning, numerologia, predykcja liczb, gry liczbowe, Google OAuth">
    <meta name="author" content="Asystent Gier Liczbowych">

    {{-- Open Graph Meta Tags (Facebook, LinkedIn) --}}
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('ogTitle', $ogTitle ?? 'Asystent Gier Liczbowych - Inteligentne Wybieranie Liczb')">
    <meta property="og:description" content="@yield('ogDescription', $ogDescription ?? 'Łączymy analizę ML, interpretację snów przez AI i numerologię, aby pomóc Ci w wyborze liczb do gry Multi Multi.')">
    <meta property="og:url" content="{{ $ogUrl ?? url()->current() }}">
    <meta property="og:image" content="{{ $ogImage ?? asset('images/og-image.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:site_name" content="Asystent Gier Liczbowych">

    {{-- Twitter Card Meta Tags --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $twitterTitle ?? 'Asystent Gier Liczbowych - Inteligentne Wybieranie Liczb' }}">
    <meta name="twitter:description" content="{{ $twitterDescription ?? 'Łączymy analizę ML, interpretację snów przez AI i numerologię.' }}">
    <meta name="twitter:image" content="{{ $twitterImage ?? asset('images/twitter-card.jpg') }}">

    {{-- Canonical URL --}}
    <link rel="canonical" href="{{ $canonicalUrl ?? url()->current() }}">

    <title>@yield('title', $title ?? 'Asystent Gier Liczbowych')</title>

    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
    @yield('content')

    <footer class="bg-gray-900 text-white py-8 mt-16">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <div class="mb-4 md:mb-0">
                    <p class="text-sm text-gray-400">
                        &copy; {{ date('Y') }} Asystent Gier Liczbowych. Wszystkie prawa zastrzeżone.
                    </p>
                </div>
                <div class="flex space-x-6">
                    <a href="/privacy" class="text-sm text-gray-400 hover:text-white transition">
                        Polityka Prywatności
                    </a>
                    <a href="/terms" class="text-sm text-gray-400 hover:text-white transition">
                        Regulamin
                    </a>
                    <a href="/contact" class="text-sm text-gray-400 hover:text-white transition">
                        Kontakt
                    </a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
