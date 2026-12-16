<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $siteSettings?->tagline ?: 'Discover inspiring events, reserve your seat, and make every gathering count with EventHub.' }}">
    @stack('meta')
    <title>@yield('title', __('messages.discover')) · {{ $siteSettings?->organization_name ?: 'EventHub' }}</title>
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('eventhub-theme');
                const prefersDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)').matches : false;
                document.documentElement.dataset.theme = saved || (prefersDark ? 'dark' : 'light');
            } catch (_) { document.documentElement.dataset.theme = 'light'; }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="public-body">
    <header class="public-header">
        <div class="public-nav-wrap">
            <a href="{{ route('home') }}" class="public-brand" aria-label="{{ $siteSettings?->organization_name ?: 'EventHub' }} home">
                @if ($siteSettings?->logo_path)
                    <img class="public-brand-logo" src="{{ asset('storage/'.$siteSettings->logo_path) }}" alt="">
                @else
                    <span class="public-brand-mark">E</span>
                @endif
                <span>{{ $siteSettings?->organization_name ?: 'EventHub' }}</span>
            </a>
            <button class="public-menu-toggle" type="button" data-public-menu-toggle aria-label="Toggle navigation" aria-expanded="false"><span></span><span></span><span></span></button>
            <nav class="public-nav" data-public-nav aria-label="Main navigation">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}">{{ __('messages.discover') }}</a>
                <a href="{{ route('events.index') }}" class="{{ request()->routeIs('events.*') ? 'is-active' : '' }}">{{ __('messages.all_events') }}</a>
                <a class="language-toggle" href="{{ route('language.switch', app()->getLocale() === 'km' ? 'en' : 'km') }}" lang="{{ app()->getLocale() === 'km' ? 'en' : 'km' }}">{{ app()->getLocale() === 'km' ? 'EN' : 'ខ្មែរ' }}</a>
                <button class="theme-toggle public-theme-toggle" type="button" data-theme-toggle aria-label="Switch theme" aria-pressed="false"><span data-theme-icon>☾</span><span data-theme-label>Dark</span></button>
                <a href="{{ route('organizer.login') }}" class="public-nav-organizer">Organizer login <span aria-hidden="true">↗</span></a>
                <a href="{{ route('organizer.register') }}" class="public-nav-organizer public-nav-signup">Start free</a>
            </nav>
        </div>
    </header>
    @if (session('success'))<div class="public-flash public-flash-success" role="status">✓ <span>{{ session('success') }}</span></div>@endif
    @if (session('mail_warning'))<div class="public-flash public-flash-warning" role="status">! <span>{{ session('mail_warning') }}</span></div>@endif
    <main>@yield('content')</main>
    <footer class="public-footer">
        <div class="public-footer-inner">
            <a href="{{ route('home') }}" class="public-brand public-brand-footer"><span class="public-brand-mark">E</span><span>{{ $siteSettings?->organization_name ?: 'EventHub' }}</span></a>
            <p>{{ $siteSettings?->tagline ?: __('messages.site_footer') }} <span lang="km" class="khmer-text">ជួបជុំ បង្កើតអនុស្សាវរីយ៍ល្អៗ</span></p>
            <span class="footer-copy">© {{ now()->year }} {{ $siteSettings?->organization_name ?: 'EventHub' }}</span>
        </div>
        @if ($siteSettings?->contact_email || $siteSettings?->contact_phone || $siteSettings?->address)
            <div class="public-contact-line">@if($siteSettings->contact_email)<a href="mailto:{{ $siteSettings->contact_email }}">{{ $siteSettings->contact_email }}</a>@endif @if($siteSettings->contact_phone)<span>{{ $siteSettings->contact_phone }}</span>@endif @if($siteSettings->address)<span>{{ $siteSettings->address }}</span>@endif</div>
        @endif
    </footer>
    @stack('scripts')
</body>
</html>
