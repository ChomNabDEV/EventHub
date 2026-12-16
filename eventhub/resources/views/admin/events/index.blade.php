@extends('admin.layouts.app')

@section('title', 'Events')
@section('breadcrumb', 'Events')

@section('content')
    <div class="page-heading heading-with-action">
        <div><span class="eyebrow">PLAN · PUBLISH · MANAGE</span><h1>Events</h1><p>Manage every event in your workspace from one place.</p></div>
        <a href="{{ route('admin.events.create') }}" class="button button-primary"><span>＋</span> New event</a>
    </div>

    <section class="panel events-panel">
        <form method="GET" action="{{ route('admin.events.index') }}" class="filter-bar">
            <div class="search-field"><span>⌕</span><input type="search" name="search" value="{{ $search }}" placeholder="Search event title or venue..."></div>
            <select name="category_id" class="filter-select" aria-label="Filter by category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
            <select name="status" class="filter-select" aria-label="Filter by status">
                <option value="">All statuses</option>
                @foreach (['published' => 'Published', 'draft' => 'Draft', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="button button-secondary">Apply filters</button>
            @if ($search !== '' || $status !== '' || $categoryId)<a href="{{ route('admin.events.index') }}" class="clear-filters">Clear</a>@endif
        </form>

        <div class="table-wrap">
            <table class="data-table events-table">
                <thead><tr><th>Event details</th><th>Date & venue</th><th>Registration</th><th>Status</th><th>Created</th><th class="align-right">Actions</th></tr></thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td>
                                <div class="table-event event-detail-cell">
                                    @if ($event->banner_image_path)
                                        <img class="event-thumb" src="{{ asset('storage/'.$event->banner_image_path) }}" alt="">
                                    @else
                                        <span class="event-thumb event-thumb-placeholder">✦</span>
                                    @endif
                                    <div><strong>{{ $event->title }}</strong><span class="table-subtext">{{ $event->category?->name ?: 'Uncategorized' }} · {{ $event->slug }}</span></div>
                                </div>
                            </td>
                            <td><strong class="table-primary-text">{{ $event->starts_at->format('d M Y') }}</strong><span class="table-subtext">{{ $event->venue }}</span></td>
                            <td><div class="registration-count"><strong>{{ number_format($event->active_registrations_count) }}</strong><span> / {{ number_format($event->capacity) }} seats</span></div><div class="progress-track"><span style="width: {{ min(100, $event->capacity > 0 ? ($event->active_registrations_count / $event->capacity) * 100 : 0) }}%"></span></div></td>
                            <td><span class="status-badge status-{{ $event->status }}">{{ ucfirst($event->status) }}</span></td>
                            <td>{{ $event->created_at->format('d M Y') }}</td>
                            <td class="align-right"><div class="table-actions"><a href="{{ route('admin.registrations.index', ['event_id' => $event->id]) }}" class="table-action">Attendees</a><a href="{{ route('admin.events.edit', $event) }}" class="table-action">Edit</a><form method="POST" action="{{ route('admin.events.destroy', $event) }}" data-confirm="Delete this event permanently? This is only allowed when there are no registrations.">@csrf @method('DELETE')<button type="submit" class="table-action danger-action">Delete</button></form></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><div class="empty-icon">✦</div><strong>{{ $search || $status || $categoryId ? 'No matching events' : 'Your event calendar starts here' }}</strong><p>{{ $search || $status || $categoryId ? 'Try changing your search or filters.' : 'Create an event to start organizing your next experience.' }}</p>@if (!$search && !$status && !$categoryId)<a href="{{ route('admin.events.create') }}" class="button button-primary button-small">Create your first event</a>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($events->hasPages())<div class="pagination-wrap">{{ $events->links() }}</div>@endif
    </section>
@endsection
