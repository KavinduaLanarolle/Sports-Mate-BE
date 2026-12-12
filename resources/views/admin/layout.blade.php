<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Sports Mate Admin</title>
    <link rel="icon" href="{{ asset('brand/mark-court-pin.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@php($r = request()->route()->getName())
@php($waiting = \App\Models\Booking::where('status', 'pending_venue')->count())
@php($newClaims = \App\Models\VenueClaim::where('status', 'new')->count())
@php($pendingPlans = \App\Models\PlanPayment::where('status', 'pending')->count())
<div class="adm">
    <aside class="side">
        <a href="{{ route('admin.dashboard') }}"><img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate"></a>
        <span class="tag">Admin</span>
        <nav aria-label="Admin">
            <a href="{{ route('admin.dashboard') }}" @if($r === 'admin.dashboard') aria-current="page" @endif>Today</a>
            <a href="{{ route('admin.bookings.index') }}" @if(str_starts_with($r, 'admin.bookings')) aria-current="page" @endif>Bookings @if($waiting)<span class="count">{{ $waiting }}</span>@endif</a>
            <a href="{{ route('admin.slots') }}" @if(str_starts_with($r, 'admin.slots')) aria-current="page" @endif>Schedule &amp; slots</a>
            <a href="{{ route('admin.venues.index') }}" @if(str_starts_with($r, 'admin.venues')) aria-current="page" @endif>Venues &amp; courts</a>
            <a href="{{ route('admin.listings.index') }}" @if(str_starts_with($r, 'admin.listings')) aria-current="page" @endif>Court map</a>
            <a href="{{ route('admin.claims.index') }}" @if(str_starts_with($r, 'admin.claims')) aria-current="page" @endif>Owner requests @if($newClaims)<span class="count">{{ $newClaims }}</span>@endif</a>
            <a href="{{ route('admin.plans.index') }}" @if(str_starts_with($r, 'admin.plans')) aria-current="page" @endif>Owner plans @if($pendingPlans)<span class="count">{{ $pendingPlans }}</span>@endif</a>
            <a href="{{ route('admin.sports.index') }}" @if(str_starts_with($r, 'admin.sports')) aria-current="page" @endif>Sports</a>
        </nav>
        <div class="me">
            <span>{{ auth()->user()->name }}<br>{{ auth()->user()->email }}</span>
            <a href="{{ route('home') }}" target="_blank">Open the booking site</a>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="sm-btn sm-btn-ghost" style="padding:0" type="submit">Sign out</button></form>
        </div>
    </aside>
    <main class="main">
        @if (session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert">@foreach ($errors->all() as $e)<p class="err">{{ $e }}</p>@endforeach</div>@endif
        @yield('content')
    </main>
</div>
</body>
</html>
