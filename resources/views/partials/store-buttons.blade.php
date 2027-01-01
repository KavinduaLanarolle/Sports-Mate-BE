@php($android = config('sportsmate.app.android_url'))
@php($ios = config('sportsmate.app.ios_url'))
<div class="stores">
    @if ($android)
        <a class="store" href="{{ $android }}" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3.5v17l9-8.5-9-8.5zm10.3 7.3L6.6 3.4l9.9 5.6-2.2 1.8zm0 2.4 2.2 1.8-9.9 5.6 7.7-7.4zm3.6-3.1 2.6 1.5c.7.4.7 1.4 0 1.8l-2.6 1.5-2.5-2.4 2.5-2.4z"/></svg><span><small>Get it on</small>Google Play</span></a>
    @else
        <span class="store is-soon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3.5v17l9-8.5-9-8.5zm10.3 7.3L6.6 3.4l9.9 5.6-2.2 1.8zm0 2.4 2.2 1.8-9.9 5.6 7.7-7.4zm3.6-3.1 2.6 1.5c.7.4.7 1.4 0 1.8l-2.6 1.5-2.5-2.4 2.5-2.4z"/></svg><span><small>Coming soon</small>Google Play</span></span>
    @endif
    @if ($ios)
        <a class="store" href="{{ $ios }}" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.1-2.8.9-3.5.9-.7 0-1.9-.8-3.1-.8-1.6 0-3 .9-3.8 2.3-1.6 2.8-.4 7 1.2 9.3.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3.1.7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.6s-2.5-1-2.5-3.7zM14.1 5.5c.6-.8 1.1-1.9 1-3-1 0-2.1.7-2.8 1.5-.6.7-1.1 1.8-1 2.9 1.1.1 2.1-.6 2.8-1.4z"/></svg><span><small>Download on the</small>App Store</span></a>
    @else
        <span class="store is-soon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.1-2.8.9-3.5.9-.7 0-1.9-.8-3.1-.8-1.6 0-3 .9-3.8 2.3-1.6 2.8-.4 7 1.2 9.3.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3.1.7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.6s-2.5-1-2.5-3.7zM14.1 5.5c.6-.8 1.1-1.9 1-3-1 0-2.1.7-2.8 1.5-.6.7-1.1 1.8-1 2.9 1.1.1 2.1-.6 2.8-1.4z"/></svg><span><small>Coming soon</small>App Store</span></span>
    @endif
</div>
