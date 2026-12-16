@extends('public.layouts.app')

@section('title', $event->title)

@push('meta')
    <meta name="robots" content="index,follow">
    <meta property="og:title" content="{{ $event->title }} · EventHub">
    <meta property="og:description" content="{{ $event->summary ?: Str::limit(strip_tags($event->description), 150) }}">
@endpush

@section('content')
    <div class="event-detail-page">
        <div class="detail-breadcrumb"><a href="{{ route('home') }}">Discover</a><span>/</span><a href="{{ route('events.index') }}">Events</a><span>/</span><strong>{{ Str::limit($event->title, 42) }}</strong></div>

        <section class="event-detail-hero">
            @if ($event->banner_image_path)
                <img src="{{ asset('storage/'.$event->banner_image_path) }}" alt="{{ $event->title }}">
            @else
                <div class="event-detail-placeholder"><span>✳</span><small>YOUR NEXT EXPERIENCE</small></div>
            @endif
            <div class="detail-hero-overlay"></div>
            <div class="detail-hero-copy"><span class="detail-hero-kicker">{{ $event->category?->name ?: 'EVENTHUB PRESENTS' }}</span><h1>{{ $event->title }}</h1><p>{{ $event->summary }}</p></div>
        </section>

        <div class="event-detail-layout">
            <article class="event-detail-main">
                @if($event->organization)<div class="p07-public-organizer">Organized by <strong>{{ $event->organization->name }}</strong></div>@endif

                <div class="detail-facts-grid">
                    <div class="detail-fact"><span class="detail-fact-icon">▦</span><div><small>DATE & TIME</small><strong>{{ $event->starts_at->format('D, d M Y') }}</strong><span>{{ $event->starts_at->format('g:i A') }}{{ $event->ends_at ? ' – '.$event->ends_at->format('g:i A') : '' }}</span></div></div>
                    <div class="detail-fact"><span class="detail-fact-icon">⌖</span><div><small>LOCATION</small><strong>{{ $event->venue }}</strong><span>{{ $event->address ?: 'See event venue details' }}</span></div></div>
                </div>

                <section class="detail-content-section">
                    <div class="section-eyebrow">ABOUT THIS EVENT</div>
                    <h2>Be part of something<br>worth remembering.</h2>
                    <div class="event-description">{{ $event->description }}</div>
                </section>

                @if ($event->address)
                    <section class="detail-location-card">
                        <div class="location-card-icon">⌖</div>
                        <div><small>EVENT LOCATION</small><strong>{{ $event->venue }}</strong><p>{{ $event->address }}</p></div>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($event->venue.' '.$event->address) }}" target="_blank" rel="noopener noreferrer">Open map ↗</a>
                    </section>
                @endif
            </article>

            <aside class="registration-card" id="register">
                <div class="registration-card-top"><span class="registration-open-dot {{ $registrationOpen ? '' : 'is-closed' }}"></span>{{ $registrationOpen ? 'REGISTRATION OPEN' : 'REGISTRATION CLOSED' }}</div>
                <div class="registration-card-title">Save your<br><span>spot.</span></div>
                <div class="p08-ticket-price"><span>Ticket price</span><strong>@if((float)$event->ticket_price > 0){{ $event->ticket_currency === 'KHR' ? '៛' : '$' }}{{ number_format((float)$event->ticket_price, $event->ticket_currency === 'KHR' ? 0 : 2) }} <small>{{ $event->ticket_currency }}</small>@else Free entry @endif</strong><small>{{ (float)$event->ticket_price > 0 ? 'Secure your registration and pay with ABA KHQR.' : 'No payment is required for this event.' }}</small></div>
                <div class="registration-seat-row"><span>Available seats</span><strong>{{ number_format($remainingSeats) }} <small>/ {{ number_format($event->capacity) }}</small></strong></div>
                <div class="seat-progress"><span style="width: {{ $event->capacity > 0 ? min(100, ($event->active_registrations_count / $event->capacity) * 100) : 100 }}%"></span></div>
                @if ($registrationOpen)
                    <form method="POST" action="{{ route('registrations.store', $event->slug) }}" class="registration-form">
                        @csrf
                        @if ($errors->any())
                            <div class="registration-errors" role="alert"><strong>Almost there — please check:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                        @endif
                        <label class="public-field"><span>{{ __('messages.full_name') }} <b>*</b></span><input type="text" name="full_name" value="{{ old('full_name') }}" placeholder="Your full name" autocomplete="name" maxlength="150" required></label>
                        <label class="public-field"><span>{{ __('messages.email') }} <b>*</b></span><input type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" maxlength="190" required></label>
                        <label class="public-field"><span>{{ __('messages.phone') }} <small>Optional</small></span><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+855 ..." autocomplete="tel" maxlength="30"></label>
                        <label class="registration-terms"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required><span>{{ __('messages.terms') }}</span></label>
                        <button type="submit" class="registration-submit">{{ __('messages.register_now') }} <span aria-hidden="true">→</span></button>
                        <div class="registration-secure-note"><span>⌑</span> Your information is used only for event registration.</div>
                    </form>
                @else
                    <div class="registration-closed-message">
                        <div class="closed-icon">{{ $remainingSeats === 0 ? '◎' : '◷' }}</div>
                        <strong>{{ $remainingSeats === 0 ? 'All seats are taken.' : 'This event is no longer accepting registrations.' }}</strong>
                        <p>{{ $remainingSeats === 0 ? 'Explore other upcoming events to find your next experience.' : 'We hope to see you at another EventHub experience.' }}</p>
                        <a href="{{ route('events.index') }}" class="button-primary">Explore other events</a>
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
