@php
    $event = $event ?? null;
    $isEdit = $formMode === 'edit';
    $startsAtValue = old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i') ?? '');
    $endsAtValue = old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i') ?? '');
@endphp

<form method="POST" action="{{ $isEdit ? route('admin.events.update', $event) : route('admin.events.store') }}" enctype="multipart/form-data" class="event-form">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="form-main-column">
        <section class="panel form-panel">
            <div class="form-section-heading"><span class="section-number">01</span><div><h2>Event information</h2><p>Start with the basics people will see first.</p></div></div>
            <div class="field-group"><label for="title">Event title <span class="required-mark">*</span></label><input id="title" name="title" type="text" maxlength="180" value="{{ old('title', $event?->title) }}" placeholder="e.g. Cambodia Digital Innovation Summit" required><small>A clear, memorable title works best.</small>@error('title')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field-group"><label for="category_id">Event category</label><select id="category_id" name="category_id"><option value="">Uncategorized</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $event?->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select><small>Manage categories from the Categories workspace.</small>@error('category_id')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field-group"><label for="summary">Short summary</label><input id="summary" name="summary" type="text" maxlength="300" value="{{ old('summary', $event?->summary) }}" placeholder="A one-line introduction to your event"><small>Optional. Maximum 300 characters.</small>@error('summary')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field-group"><label for="description">Description <span class="required-mark">*</span></label><textarea id="description" name="description" rows="7" maxlength="10000" placeholder="Tell guests what the event is about, what they will experience, and who should attend..." required>{{ old('description', $event?->description) }}</textarea><small>Use clear details so participants know what to expect.</small>@error('description')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field-group"><label for="banner_image">Event cover image</label><input id="banner_image" name="banner_image" type="file" accept="image/jpeg,image/png,image/webp" data-image-input><small>JPG, PNG, or WebP. Maximum file size: 4 MB.</small>@error('banner_image')<span class="field-error">{{ $message }}</span>@enderror
                <div class="image-preview-wrap" data-image-preview-wrap @if (!$event?->banner_image_path) hidden @endif>
                    <img src="{{ $event?->banner_image_path ? asset('storage/'.$event->banner_image_path) : '' }}" alt="Event cover preview" data-image-preview>
                </div>
            </div>
        </section>

        <section class="panel form-panel">
            <div class="form-section-heading"><span class="section-number">02</span><div><h2>When & where</h2><p>Help participants know exactly when and where to arrive.</p></div></div>
            <div class="form-two-col">
                <div class="field-group"><label for="starts_at">Start date & time <span class="required-mark">*</span></label><input id="starts_at" name="starts_at" type="datetime-local" value="{{ $startsAtValue }}" required>@error('starts_at')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="field-group"><label for="ends_at">End date & time</label><input id="ends_at" name="ends_at" type="datetime-local" value="{{ $endsAtValue }}"><small>Optional, must be after the start.</small>@error('ends_at')<span class="field-error">{{ $message }}</span>@enderror</div>
            </div>
            <div class="field-group"><label for="venue">Venue <span class="required-mark">*</span></label><input id="venue" name="venue" type="text" maxlength="180" value="{{ old('venue', $event?->venue) }}" placeholder="e.g. Factory Phnom Penh" required>@error('venue')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field-group"><label for="address">Full address</label><input id="address" name="address" type="text" maxlength="255" value="{{ old('address', $event?->address) }}" placeholder="Street, district, city"><small>Optional directions or location details.</small>@error('address')<span class="field-error">{{ $message }}</span>@enderror</div>
        </section>
    </div>

    <aside class="form-side-column">
        <section class="panel form-panel publish-panel">
            <div class="form-section-heading"><span class="section-number">03</span><div><h2>Publishing</h2><p>Choose who can see this event.</p></div></div>
            <div class="field-group"><label for="status">Event status</label><select id="status" name="status">
                @foreach (['draft' => 'Draft — keep private', 'published' => 'Published — visible to guests', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $event?->status ?? 'draft') === $value)>{{ $label }}</option>
                @endforeach
            </select>@error('status')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field-group"><label for="capacity">Registration capacity <span class="required-mark">*</span></label><input id="capacity" name="capacity" type="number" min="{{ max(1, $event?->active_registrations_count ?? 1) }}" max="1000000" value="{{ old('capacity', $event?->capacity ?? 100) }}" required><small>Maximum number of active registrations. Existing active registrations cannot be undercut.</small>@error('capacity')<span class="field-error">{{ $message }}</span>@enderror</div>
            @if ($isEdit)
                <div class="capacity-note"><span>Currently registered</span><strong>{{ number_format($event->active_registrations_count ?? 0) }} / {{ number_format($event->capacity) }}</strong></div>
            @endif
            <div class="field-group">
                <label for="ticket_price">Ticket price <span class="required-mark">*</span></label>
                <input id="ticket_price" name="ticket_price" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('ticket_price', $event?->ticket_price ?? 0) }}" required inputmode="decimal">
                <small>Enter 0 for free entry. Paid tickets are collected from guests separately from your EventHub subscription.</small>
                @error('ticket_price')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field-group">
                <label for="ticket_currency">Ticket currency <span class="required-mark">*</span></label>
                <select id="ticket_currency" name="ticket_currency" required>
                    <option value="USD" @selected(old('ticket_currency', $event?->ticket_currency ?? 'USD') === 'USD')>USD — US Dollar</option>
                    <option value="KHR" @selected(old('ticket_currency', $event?->ticket_currency ?? 'USD') === 'KHR')>KHR — Cambodian Riel</option>
                </select>
                <small>KHR prices must be whole numbers of at least 100៛. Currency cannot change after guests register.</small>
                @error('ticket_currency')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </section>
        <section class="form-guidance"><div class="guidance-icon">✦</div><strong>Ready for a great event?</strong><p>Double-check the date, venue, and capacity before publishing. You can save as a draft and finish the details later.</p></section>
        <div class="form-actions"><button type="submit" class="button button-primary button-wide">{{ $isEdit ? 'Save changes' : 'Create event' }} <span>→</span></button><a href="{{ route('admin.events.index') }}" class="button button-secondary button-wide">Cancel</a></div>
    </aside>
</form>
