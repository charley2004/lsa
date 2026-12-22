<!doctype html>
<html lang="en">
<head>
    @php
        // Inline @section('x', '...') values arrive already HTML-escaped by
        // Blade; decode once here so the {{ }} below escapes exactly once
        // (otherwise "Today's" / "&" render as visible &#039; / &amp; entities).
        $pageTitle = html_entity_decode(trim($__env->yieldContent('title', 'LSA — LEGIT SOURCE ANALYSIS')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pageDescription = html_entity_decode(trim($__env->yieldContent('description', 'Data-driven football match analysis: projected goals (xG), recent form, head-to-head and model probabilities checked against the bookmaker\'s price — with every result published, hits and misses alike.')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $canonicalUrl = url()->current();
        $ogImageUrl = asset('images/og-default.png');
        $telegramUrl = config('lsa.telegram_url');
        $robots = trim($__env->yieldContent('robots', 'index, follow'));
        $ogType = trim($__env->yieldContent('og_type', 'website'));
    @endphp

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="theme-color" content="#0b1220">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Favicons -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">

    <!-- Open Graph -->
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="LSA — LEGIT SOURCE ANALYSIS">
    <meta property="og:locale" content="en_US">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="LSA — LEGIT SOURCE ANALYSIS">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">

    <!-- Structured data -->
    <script type="application/ld+json">
        {!! json_encode([
            '@@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/') . '#organization',
                    'name' => 'LSA',
                    'legalName' => 'LEGIT SOURCE ANALYSIS',
                    'alternateName' => 'LEGIT SOURCE ANALYSIS',
                    'url' => url('/'),
                    'logo' => asset('images/icon-512.png'),
                    'sameAs' => [$telegramUrl],
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '#website',
                    'name' => 'Legit Source Analysis',
                    'alternateName' => 'LSA',
                    'url' => url('/'),
                    'publisher' => ['@id' => url('/') . '#organization'],
                    'inLanguage' => 'en',
                ],
            ],
        ], JSON_UNESCAPED_SLASHES) !!}
    </script>

    <script>
        // Enables entrance animations. Safety net: if lsa.js fails to load, show everything.
        document.documentElement.classList.add('js');
        if (/(^|; )lsa_member=/.test(document.cookie)) document.documentElement.classList.add('is-member');
        setTimeout(function () { if (!window.LSA_READY) document.documentElement.classList.remove('js'); }, 2500);
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    {{-- ?v= changes whenever the file changes, so the server can send long-lived
         cache headers for these without visitors getting stale CSS/JS. --}}
    <link rel="stylesheet" href="{{ asset('css/lsa.css') }}?v={{ @filemtime(public_path('css/lsa.css')) }}">
    <script src="{{ asset('js/lsa.js') }}?v={{ @filemtime(public_path('js/lsa.js')) }}" defer></script>
    <script src="{{ asset('js/analytics.js') }}?v={{ @filemtime(public_path('js/analytics.js')) }}" defer></script>
    @stack('head')
</head>
<body>

@php
    $navItems = [
        ['home',     'Home'],
        ['analysis', 'Analysis'],
        ['combos',   'Combos'],
        ['results',  'Results'],
        ['about',    'About'],
        ['contact',  'Contact'],
        ['account',  'Members'],
    ];
@endphp

<a class="skip-link" href="#main">Skip to content</a>

<header class="nav" data-nav>
    <div class="container nav__inner">
        <a href="{{ route('home') }}" class="brand" aria-label="LSA home">
            <img class="brand__mark" src="{{ asset('images/badge-256.png') }}" width="32" height="32" alt="">
            <span class="brand__text"><span class="brand__name">LSA</span><span class="brand__sub">LEGIT SOURCE ANALYSIS</span></span>
        </a>

        <nav class="nav__links" aria-label="Primary">
            @foreach ($navItems as [$route, $label])
                <a class="nav__link" href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        {{-- These pages are cached for everyone, so the server must not print who is logged in:
             the is-member class (set in <head>) picks which buttons show. --}}
        <div class="nav__actions">
            <a class="btn btn--ghost btn--sm nav__telegram" href="{{ $telegramUrl }}" rel="noopener" target="_blank" aria-label="Join LSA on Telegram"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.05 3.56 17.9 19.33c-.24 1.07-.87 1.33-1.76.83l-4.86-3.58-2.35 2.26c-.26.26-.48.48-.98.48l.35-4.94L17.3 6.1c.38-.34-.08-.53-.59-.19L8.3 11.14l-4.87-1.52c-1.06-.33-1.08-1.06.22-1.57L19.7 2.26c.88-.33 1.65.2 1.35 1.3z"/></svg></a>
            <a class="btn btn--ghost btn--sm nav__login" href="{{ route('login') }}" data-guest>Log in</a>
            <a class="btn btn--primary btn--sm" href="{{ route('register') }}" data-guest>Sign up</a>
            <a class="btn btn--primary btn--sm" href="{{ route('account') }}" data-member>My combos</a>
        </div>

        <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="menu" data-menu-toggle>
            <span class="sr-only">Menu</span><i></i><i></i>
        </button>
    </div>
</header>

<div class="menu" id="menu" data-menu>
    @foreach ($navItems as $i => [$route, $label])
        <a href="{{ route($route) }}" style="--i:{{ $i }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }} <span class="num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span></a>
    @endforeach
    <a href="{{ route('login') }}" style="--i:{{ count($navItems) }}" data-guest>Log in</a>
    <a href="{{ $telegramUrl }}" rel="noopener" target="_blank" style="--i:{{ count($navItems) }}">Join on Telegram <span class="num">{{ str_pad(count($navItems) + 1, 2, '0', STR_PAD_LEFT) }}</span></a>
    <p class="menu__note" style="--i:{{ count($navItems) + 1 }}">Educational analysis only. Not betting advice. 18+</p>
</div>

<main id="main">
    @yield('content')
</main>

<footer class="footer">
    <div class="container">
        <div class="footer__grid">
            <div class="footer__brand">
                <a href="{{ route('home') }}" class="brand brand--light" aria-label="LSA home">
                    <img class="brand__mark" src="{{ asset('images/badge-256-light.png') }}" width="32" height="32" alt="">
                    <span class="brand__text"><span class="brand__name">LSA</span><span class="brand__sub">LEGIT SOURCE ANALYSIS</span></span>
                </a>
                <p>Data-driven football analysis, with every result on the record.</p>
            </div>
            <nav class="footer__col" aria-label="Platform">
                <h3>Platform</h3>
                <a href="{{ route('analysis') }}">Analysis</a>
                <a href="{{ route('combos') }}">Combos</a>
                <a href="{{ route('results') }}">Results</a>
                <a href="{{ route('account') }}">Members</a>
                <a href="{{ route('analysis.archive') }}">Leagues &amp; archive</a>
                <a href="{{ route('about') }}">About</a>
            </nav>
            <nav class="footer__col" aria-label="Company">
                <h3>Company</h3>
                <a href="{{ route('contact') }}">Contact</a>
                <a href="{{ route('disclaimer') }}">Disclaimer</a>
                <a href="{{ route('privacy') }}">Privacy Policy</a>
                <a href="{{ $telegramUrl }}" rel="noopener" target="_blank">Telegram</a>
            </nav>
            <div class="footer__notice">
                <h3>Important</h3>
                <p>LSA publishes educational football analysis. It is not betting advice and does not guarantee any outcome. Some links on this site are affiliate links — we may earn a commission if you sign up through them, at no extra cost to you, and this never affects which fixtures we analyse or how we report results. 18+ only. If gambling stops being fun, stop and seek support at <a href="https://www.begambleaware.org" rel="noopener" target="_blank">BeGambleAware.org</a>.</p>
            </div>
        </div>
        <div class="footer__bottom">
            <p>© {{ date('Y') }} LSA — LEGIT SOURCE ANALYSIS</p>
            <p class="num">Built on data, judged on results.</p>
        </div>
    </div>
</footer>

@stack('scripts')
</body>
</html>
