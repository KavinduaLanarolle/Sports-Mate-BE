<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="description" content="@yield('description', 'Find every sports court in Sri Lanka and book one in three taps.')">
    <title>@yield('title', 'Book a court') · Sports Mate</title>
    <link rel="icon" href="{{ asset('brand/mark-court-pin.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body class="has-mnav @yield('body_class')">
@php($nav = request()->route()?->getName() ?? '')
@php($isBook = in_array($nav, ['book', 'venue', 'checkout']))
<header class="top">
    <div class="wrap">
        <a class="logo" href="{{ route('home') }}" aria-label="Sports Mate home"><img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate"></a>
        <nav aria-label="Main">
            <a href="{{ route('book') }}" @if($isBook) aria-current="page" @endif>Book</a>
            <a href="{{ route('map') }}" @if($nav === 'map') aria-current="page" @endif>Court map</a>
            <a href="{{ route('owners') }}" @if($nav === 'owners') aria-current="page" @endif>For owners</a>
            <a href="{{ route('games.index') }}" @if(str_starts_with($nav, 'games')) aria-current="page" @endif>My games</a>
            @auth
                <a href="{{ route('account') }}" @if($nav === 'account') aria-current="page" @endif>Wallet · {{ lkr(auth()->user()->wallet_balance) }}</a>
            @else
                <a href="{{ route('signin') }}" @if($nav === 'signin') aria-current="page" @endif>Sign in</a>
            @endauth
        </nav>
        <a class="pill" href="{{ route('book') }}">Book a court</a>
    </div>
</header>

<main>
    @if (session('status'))
        <div class="wrap"><div class="flash ok" role="status">{{ session('status') }}</div></div>
    @endif
    @yield('content')
</main>

<footer class="foot">
    <div class="wrap">
        <div class="foot-cols">
            <div><img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate" height="28"><p>Every court in Sri Lanka. Book one in three taps.</p></div>
            <nav aria-label="Players"><b>Play</b><a href="{{ route('book') }}">Book a court</a><a href="{{ route('map') }}">Court map</a><a href="{{ route('games.index') }}">My games</a></nav>
            <nav aria-label="Owners"><b>Court owners</b><a href="{{ route('owners') }}">List your court</a><a href="{{ route('map') }}">Claim your venue</a></nav>
        </div>
        <div class="foot-base"><span>© {{ date('Y') }} Sports Mate · Prices in LKR</span><span>Map data © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors</span></div>
    </div>
</footer>

<nav class="sm-nav mnav" aria-label="Main">
    <a href="{{ route('book') }}" @if($isBook || $nav === 'home') aria-current="page" @endif>
        <svg class="sm-ico" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>Book</a>
    <a href="{{ route('map') }}" @if($nav === 'map') aria-current="page" @endif>
        <svg class="sm-ico" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>Map</a>
    <a href="{{ route('games.index') }}" @if(str_starts_with($nav, 'games')) aria-current="page" @endif>
        <svg class="sm-ico" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>My games</a>
    <a href="{{ auth()->check() ? route('account') : route('signin') }}" @if(in_array($nav, ['account', 'signin'])) aria-current="page" @endif>
        <svg class="sm-ico" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>{{ auth()->check() ? 'Wallet' : 'Sign in' }}</a>
</nav>
<script>
// Fade sections in as they scroll into view (skipped when the user prefers reduced motion).
(() => {
    const els = document.querySelectorAll('.reveal, .zoom');
    if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) { els.forEach(e => e.classList.add('in')); return; }
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -10% 0px' });
    els.forEach(e => io.observe(e));
    const top = document.querySelector('.top');
    const onScroll = () => top.classList.toggle('scrolled', scrollY > 8);
    addEventListener('scroll', onScroll, { passive: true }); onScroll();
})();
</script>
@stack('scripts')
</body>
</html>
