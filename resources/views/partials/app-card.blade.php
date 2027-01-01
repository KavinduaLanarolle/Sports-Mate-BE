<div class="app-card">
    <img class="app-card-icon" src="{{ asset('brand/app-icon.svg') }}" alt="">
    <div>
        <h2 class="sm-h2">{{ $title }}</h2>
        <p class="sm-meta">{{ $text }}</p>
        @include('partials.store-buttons')
    </div>
</div>
