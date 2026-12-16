@extends('public.layouts.app')

@section('title', __('messages.discover'))

@section('content')
    <section class="discover-hero">
        <div class="hero-glow hero-glow-one"></div>
        <div class="hero-glow hero-glow-two"></div>
        <div class="discover-hero-inner">
            <div class="hero-copy">
                <div class="hero-kicker"><span class="hero-kicker-dot"></span> {{ __('messages.hero_kicker') }}</div>
                <h1>{{ __('messages.hero_title_one') }}<br><span>{{ __('messages.hero_title_two') }}</span></h1>
                <p>{{ __('messages.hero_description') }}</p>
                <div class="hero-khmer" lang="km">ស្វែងរកព្រឹត្តិការណ៍ដែលអ្នកចូលចិត្ត និងចុះឈ្មោះបានយ៉ាងងាយស្រួល។</div>
                <a href="#upcoming-events" class="hero-cta">{{ __('messages.explore_events') }} <span aria-hidden="true">↓</span></a>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="hero-orbit hero-orbit-a"></div>
                <div class="hero-orbit hero-orbit-b"></div>
                <div class="hero-event-tile hero-event-tile-back"><span class="tile-mini-label">MAKE CONNECTIONS</span><strong>Ideas<br>become<br><em>impact.</em></strong><span class="tile-decoration">✳</span></div>
                <div class="hero-event-tile hero-event-tile-front"><div class="tile-topline"><span>EVENTHUB</span><span>✦</span></div><div class="tile-calendar"><b>15</b><span>DEC</span></div><div class="tile-mini-label">GOOD PEOPLE. GOOD IDEAS.</div><div class="tile-bottom-line"><span></span><span></span><span></span></div></div>
                <div class="hero-floating-dot hero-dot-one"></div><div class="hero-floating-dot hero-dot-two"></div>
            </div>
        </div>
        <div class="hero-bottom-line"><span>Discover</span><i></i><span>Connect</span><i></i><span>Experience</span></div>
    </section>

    <section class="event-discovery-section" id="upcoming-events">
        <div class="section-heading-row">
            <div>
                <div class="section-eyebrow">{{ __('messages.curated') }}</div>
                <h2>{{ __('messages.upcoming_events') }}<span class="heading-period">.</span></h2>
                <p class="section-subtitle">{{ __('messages.calendar_inspiration') }}</p>
            </div>
            <div class="events-count-note"><span class="count-dot"></span>{{ $events->total() }} {{ Str::plural('event', $events->total()) }} available</div>
        </div>

        <form class="event-search-panel" method="GET" action="{{ route('events.index') }}" role="search">
            <label class="event-search-input-wrap">
                <span class="search-icon" aria-hidden="true">⌕</span>
                <span class="sr-only">Search events</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('messages.search_placeholder') }}">
            </label>
            <label class="event-period-select">
                <span class="sr-only">Filter by date</span>
                <select name="period">
                    <option value="">{{ __('messages.any_date') }}</option>
                    <option value="today" @selected($period === 'today')>{{ __('messages.today') }}</option>
                    <option value="week" @selected($period === 'week')>{{ __('messages.this_week') }}</option>
                    <option value="month" @selected($period === 'month')>{{ __('messages.this_month') }}</option>
                </select>
            </label>
            <label class="event-category-select"><span class="sr-only">{{ __('messages.category') }}</span><select name="category"><option value="">{{ __('messages.any_category') }}</option>@foreach($categories as $eventCategory)<option value="{{ $eventCategory->slug }}" @selected($category === $eventCategory->slug)>{{ $eventCategory->name }}</option>@endforeach</select></label>
            <button type="submit" class="search-submit">{{ __('messages.search_events') }} <span aria-hidden="true">→</span></button>
            @if ($search !== '' || $period !== '' || $category !== '')
                <a href="{{ route('events.index') }}" class="clear-search">Clear</a>
            @endif
        </form>

        @if ($featuredEvent && $search === '' && $period === '' && $category === '')
            <a href="{{ route('events.show', $featuredEvent->slug) }}" class="featured-event-card">
                <div class="featured-event-image">
                    @if ($featuredEvent->banner_image_path)
                        <img src="{{ asset('storage/'.$featuredEvent->banner_image_path) }}" alt="{{ $featuredEvent->title }}" loading="lazy">
                    @else
                        <div class="event-image-placeholder featured-placeholder"><span>✳</span><small>FEATURED EXPERIENCE</small></div>
                    @endif
                    <span class="featured-label">{{ __('messages.featured') }}</span>
                </div>
                <div class="featured-event-copy">
                    <div class="event-card-meta"><span class="event-meta-pill">{{ __('messages.next_up') }}</span><span>{{ $featuredEvent->starts_at->format('D, d M Y') }}</span></div>
                    <h3>{{ $featuredEvent->title }}</h3>
                    <p>{{ $featuredEvent->summary ?: Str::limit(strip_tags($featuredEvent->description), 145) }}</p>
                    <div class="featured-event-bottom">
                        <span class="event-venue"><span aria-hidden="true">⌖</span> {{ $featuredEvent->venue }}</span>
                        <span class="featured-link">{{ __('messages.explore_event') }} <b aria-hidden="true">↗</b></span>
                    </div>
                </div>
            </a>
        @endif

        <div class="event-grid-heading" id="all-events">
            <div><h3>{{ $search !== '' ? __('messages.search_results') : __('messages.find_memorable') }}</h3><span>{{ __('messages.choose_event') }}</span></div>
            <span class="results-label">{{ $events->total() }} {{ __('messages.results') }}</span>
        </div>

        @if ($events->count())
            <div class="public-event-grid">
                @foreach ($events as $event)
                    @php($seatsLeft = max(0, $event->capacity - $event->active_registrations_count))
                    <a href="{{ route('events.show', $event->slug) }}" class="public-event-card">
                        <div class="public-event-image">
                            @if ($event->banner_image_path)
                                <img src="{{ asset('storage/'.$event->banner_image_path) }}" alt="{{ $event->title }}" loading="lazy">
                            @else
                                <div class="event-image-placeholder palette-{{ $loop->iteration % 4 }}"><span>{{ ['✳', '◈', '✦', '◎'][$loop->index % 4] }}</span><small>EVENTHUB EXPERIENCE</small></div>
                            @endif
                            <div class="event-date-badge"><strong>{{ $event->starts_at->format('d') }}</strong><span>{{ $event->starts_at->format('M') }}</span></div>
                        </div>
                        <div class="public-event-card-body">
                            <div class="event-card-time">{{ $event->starts_at->format('D · g:i A') }}</div>
                            @if($event->category)<span class="public-category-chip" style="--category-color: {{ $event->category->color }}">{{ $event->category->name }}</span>@endif
                            <h4>{{ $event->title }}</h4>
                            <p>{{ $event->summary ?: Str::limit(strip_tags($event->description), 92) }}</p>
                            <div class="public-event-card-footer">
                                <span class="event-venue"><span aria-hidden="true">⌖</span> {{ Str::limit($event->venue, 29) }}</span>
                                @if ($seatsLeft > 0)
                                    <span class="seats-left">{{ $seatsLeft }} {{ __('messages.seats_left') }}</span>
                                @else
                                    <span class="seats-full">{{ __('messages.full') }}</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="public-pagination">{{ $events->links() }}</div>
        @else
            <div class="public-empty-state">
                <div class="empty-state-icon">✳</div>
                <h3>{{ __('messages.no_events') }}</h3>
                <p>{{ __('messages.no_events_hint') }}</p>
                @if ($search !== '' || $period !== '' || $category !== '')
                    <a href="{{ route('events.index') }}" class="button-primary">{{ __('messages.view_all_events') }}</a>
                @endif
            </div>
        @endif
    </section>

    <section class="public-bottom-cta">
        <div><span class="section-eyebrow section-eyebrow-light">HAVE SOMETHING TO SHARE?</span><h2>Bring your next idea<br>to life with EventHub.</h2></div>
        <a href="{{ route('admin.login') }}" class="cta-light-button">Manage your events <span aria-hidden="true">↗</span></a>
        <span class="cta-decoration" aria-hidden="true">✳</span>
    </section>
@endsection
