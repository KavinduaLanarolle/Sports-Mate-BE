<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <title>@yield('title', 'Book a court') · Sports Mate</title>
    <link rel="icon" href="{{ asset('brand/mark-court-pin.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="has-mnav @yield('body_class')">
@php($nav = request()->route()?->getName() ?? '')
<header class="top">
    <div class="wrap">
        <a class="logo" href="{{ route('home') }}" aria-label="Sports Mate home"><img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate"></a>
        <nav aria-label="Main">
            <a href="{{ route('home') }}" @if(str_starts_with($nav, 'home') || str_starts_with($nav, 'venue') || $nav === 'checkout') aria-current="page" @endif>Book</a>
            <a href="{{ route('games.index') }}" @if(str_starts_with($nav, 'games')) aria-current="page" @endif>My games</a>
            @auth
                <a href="{{ route('account') }}" @if($nav === 'account') aria-current="page" @endif>Wallet · {{ lkr(auth()->user()->wallet_balance) }}</a>
            @else
                <a href="{{ route('signin') }}" @if($nav === 'signin') aria-current="page" @endif>Sign in</a>
            @endauth
        </nav>
    </div>
</header>

<main>
    <div class="wrap">
        @if (session('status'))
            <div class="flash ok" role="status">{{ session('status') }}</div>
        @endif
    </div>
    @yield('content')
</main>

<footer class="foot">
    <div class="wrap"><span>Sports Mate · Book a court in three taps.</span><span>Prices in LKR</span></div>
</footer>

<nav class="sm-nav mnav" aria-label="Main">
    <a href="{{ route('home') }}" @if(str_starts_with($nav, 'home') || str_starts_with($nav, 'venue') || $nav === 'checkout') aria-current="page" @endif>
        <svg class="sm-ico" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>Book</a>
    <a href="{{ route('games.index') }}" @if(str_starts_with($nav, 'games')) aria-current="page" @endif>
        <svg class="sm-ico" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>My games</a>
    <a href="{{ auth()->check() ? route('account') : route('signin') }}" @if(in_array($nav, ['account', 'signin'])) aria-current="page" @endif>
        <svg class="sm-ico" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>{{ auth()->check() ? 'Wallet' : 'Sign in' }}</a>
</nav>
@stack('scripts')
</body>
</html>
