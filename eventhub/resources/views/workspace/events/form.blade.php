@extends('workspace.layouts.app')
@section('title',$mode==='create'?'Create event':'Edit event')@section('heading',$mode==='create'?'Create event':'Edit event')
@section('content')
<div class="p07-page-heading"><div><div class="p07-eyebrow">EVENT BUILDER</div><h1>{{ $mode==='create'?'Create an event':'Edit event' }}</h1><p>Only members of {{ $currentOrganization->name }} can manage this event.</p></div><a class="p07-button p07-button-secondary" href="{{ route('workspace.events.index') }}">← Back to events</a></div>
<div class="p07-panel p07-form-panel"><form method="POST" enctype="multipart/form-data" action="{{ $mode==='create'?route('workspace.events.store'):route('workspace.events.update',$event->id) }}">@csrf @if($mode==='edit')@method('PUT')@endif
<div class="p07-form-grid"><label class="p07-field p07-full">Event title<input name="title" value="{{ old('title',$event->title) }}" required maxlength="180"></label>
<label class="p07-field">Category<select name="category_id"><option value="">No category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$event->category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
<label class="p07-field">Status<select name="status">@foreach(['draft','published','cancelled'] as $status)<option value="{{ $status }}" @selected(old('status',$event->status ?: 'draft')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
<label class="p07-field p07-full">Short summary<input name="summary" value="{{ old('summary',$event->summary) }}" maxlength="300"></label>
<label class="p07-field p07-full">Description<textarea name="description" rows="6" required>{{ old('description',$event->description) }}</textarea></label>
<label class="p07-field">Venue<input name="venue" value="{{ old('venue',$event->venue) }}" required maxlength="180"></label>
<label class="p07-field">Address<input name="address" value="{{ old('address',$event->address) }}" maxlength="255"></label>
<label class="p07-field">Start date & time<input type="datetime-local" name="starts_at" value="{{ old('starts_at',$event->starts_at?->format('Y-m-d\TH:i')) }}" required></label>
<label class="p07-field">End date & time<input type="datetime-local" name="ends_at" value="{{ old('ends_at',$event->ends_at?->format('Y-m-d\TH:i')) }}"></label>
<label class="p07-field">Capacity<input type="number" name="capacity" min="1" max="1000000" value="{{ old('capacity',$event->capacity ?: 50) }}" required></label>
<label class="p07-field">Ticket price<input type="number" name="ticket_price" min="0" step="0.01" max="9999999999.99" value="{{ old('ticket_price',$event->ticket_price ?? 0) }}" required><small>Set 0 for a free event. Guest payments are tracked separately from your EventHub subscription.</small></label>
<label class="p07-field">Ticket currency<select name="ticket_currency" required><option value="USD" @selected(old('ticket_currency',$event->ticket_currency ?: 'USD')==='USD')>USD — US Dollar</option><option value="KHR" @selected(old('ticket_currency',$event->ticket_currency ?: 'USD')==='KHR')>KHR — Cambodian Riel</option></select><small>Currency is locked after the first guest registration to protect historical ticket records.</small></label>
<label class="p07-field">Event banner<input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP. Maximum 4 MB.</small></label></div>
<div class="p07-form-actions"><button class="p07-button p07-button-primary" type="submit">{{ $mode==='create'?'Create event':'Save changes' }}</button><a class="p07-link" href="{{ route('workspace.events.index') }}">Cancel</a></div></form></div>
@endsection
