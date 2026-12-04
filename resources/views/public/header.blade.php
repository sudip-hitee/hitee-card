{{-- Shared public header: same brand bar on every customer-facing page. --}}
<nav class="nav" id="nav">
    <div class="wrap nav-in">
        <a href="{{ url('/') }}" aria-label="Hitee home" class="nav-brand">
            @if($lightSurface ?? false)
            <img src="{{ asset('assets/img/hitee/logo-mobility.webp') }}" alt="Hitee Mobility" class="nav-logo" width="104" height="34">
            @else
            <picture>
                <source srcset="{{ asset('assets/img/hitee/logo-mobility-white.webp') }}" media="(prefers-color-scheme: dark)">
                <img src="{{ asset('assets/img/hitee/logo-mobility.webp') }}" alt="Hitee Mobility" class="nav-logo" width="104" height="34">
            </picture>
            @endif
        </a>
        <div class="nav-links">
            <a href="{{ route('explore') }}" @if(request()->routeIs('explore')) aria-current="page" @endif>Live map</a>
            <a href="{{ url('/#network') }}">The network</a>
            <a href="{{ url('/#pilot') }}">Pilot</a>
            <a href="{{ url('/#faq') }}">FAQ</a>
        </div>
        <div class="nav-end">
            @guest
                <a href="{{ route('login') }}" class="nav-signin">Sign in</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Get your card</a>
            @else
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Open dashboard</a>
            @endguest
        </div>
    </div>
</nav>
