<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin sign in · Sports Mate</title>
<link rel="icon" href="{{ asset('brand/mark-court-pin.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/tokens.css') }}"><link rel="stylesheet" href="{{ asset('css/components.css') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}"></head>
<body>
<div class="login">
    <form method="post" action="{{ route('admin.login.submit') }}">
        @csrf
        <img src="{{ asset('brand/lockup-horizontal.svg') }}" alt="Sports Mate" style="height:36px">
        <h1 class="h1" style="font-size:32px">Admin sign in</h1>
        <div class="sm-field"><label for="email">Email</label><input class="sm-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
        <div class="sm-field"><label for="password">Password</label><input class="sm-input" id="password" name="password" type="password" autocomplete="current-password" required></div>
        @error('email')<p class="err" role="alert">{{ $message }}</p>@enderror
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="sm-btn sm-btn-primary sm-btn-block" type="submit">Sign in</button>
    </form>
</div>
</body></html>
