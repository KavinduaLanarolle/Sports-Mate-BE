@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="wrap" style="max-width:480px">
    <section class="page-head">
        <h1 class="h1">Sign in</h1>
        <p class="lede">Use your email. We'll send you a code, no password needed.</p>
    </section>
    @if ($email)
        <form method="post" action="{{ route('signin.verify') }}" class="sm-col">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}">
            <input type="hidden" name="next" value="{{ $next }}">
            <div class="sm-field">
                <label for="code">Code sent to {{ $email }}</label>
                <div class="otp"><input class="sm-input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required autofocus></div>
                @if ($debug)<span class="sm-help">Test mode: your code is <b>{{ $debug }}</b></span>@endif
                @error('code')<span class="err" role="alert">{{ $message }}</span>@enderror
            </div>
            <div class="sm-field">
                <label for="name">Your name <span class="sm-meta">(first time only)</span></label>
                <input class="sm-input" id="name" name="name" autocomplete="name">
            </div>
            <button class="sm-btn sm-btn-primary sm-btn-block" type="submit">Continue</button>
        </form>
        <form method="post" action="{{ route('signin.code') }}" style="margin-top:var(--space-3)">
            @csrf
            <input type="hidden" name="email" value="{{ $email }}"><input type="hidden" name="next" value="{{ $next }}">
            <button class="sm-btn sm-btn-ghost" type="submit">Send a new code</button>
        </form>
    @else
        <form method="post" action="{{ route('signin.code') }}" class="sm-col">
            @csrf
            <input type="hidden" name="next" value="{{ $next }}">
            <div class="sm-field">
                <label for="email">Email</label>
                <input class="sm-input" id="email" name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@gmail.com" value="{{ old('email') }}" required autofocus>
                @error('email')<span class="err" role="alert">{{ $message }}</span>@enderror
            </div>
            <button class="sm-btn sm-btn-primary sm-btn-block" type="submit">Send code</button>
        </form>
    @endif
</div>
@endsection
