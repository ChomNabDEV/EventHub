@extends('admin.layouts.app')

@section('title', __('messages.settings'))
@section('breadcrumb', __('messages.settings'))

@section('content')
    <div class="page-heading"><span class="eyebrow">ORGANIZER PROFILE</span><h1>{{ __('messages.settings') }}</h1><p>Customize the public identity and contact details shown across your EventHub website.</p></div>

    <div class="settings-grid">
        <section class="panel form-panel">
            <div class="panel-heading"><div><h2>{{ __('messages.branding') }}</h2><p>Your branding appears in public navigation, page titles, and organizer contact details.</p></div></div>
            <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="settings-form">
                @csrf @method('PUT')
                <div class="field-group"><label for="organization_name">{{ __('messages.organization_name') }}</label><input id="organization_name" name="organization_name" value="{{ old('organization_name', $settings->organization_name) }}" maxlength="120" required></div>
                <div class="field-group"><label for="tagline">{{ __('messages.tagline') }}</label><input id="tagline" name="tagline" value="{{ old('tagline', $settings->tagline) }}" maxlength="255" placeholder="Bring people together."></div>
                <div class="form-two-col">
                    <div class="field-group"><label for="contact_email">{{ __('messages.contact_email') }}</label><input id="contact_email" type="email" name="contact_email" value="{{ old('contact_email', $settings->contact_email) }}" maxlength="190"></div>
                    <div class="field-group"><label for="contact_phone">{{ __('messages.contact_phone') }}</label><input id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $settings->contact_phone) }}" maxlength="40"></div>
                </div>
                <div class="field-group"><label for="address">{{ __('messages.address') }}</label><input id="address" name="address" value="{{ old('address', $settings->address) }}" maxlength="255"></div>
                <div class="field-group"><label for="logo">Organization logo</label><input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP. Maximum 2 MB.</small></div>
                @if($settings->logo_path)
                    <div class="settings-logo-preview"><img src="{{ asset('storage/'.$settings->logo_path) }}" alt="Current organization logo"><label class="checkbox-line"><input type="checkbox" name="remove_logo" value="1"> Remove current logo when saving</label></div>
                @endif
                <button class="button button-primary" type="submit">{{ __('messages.save_changes') }} <span>→</span></button>
            </form>
        </section>

        <aside class="settings-side-column">
            <section class="panel settings-info-card"><div class="settings-info-icon">✉</div><h2>Email delivery</h2><p>Registration confirmations are sent immediately. Reminder emails are scheduled for the 24 hours before an event.</p><p>Configure your SMTP account in the project's <code>.env</code> file. During local development, use <code>MAIL_MAILER=log</code> to inspect generated messages in <code>storage/logs/laravel.log</code>.</p><a href="{{ route('admin.participants.index') }}" class="text-link">Open participant CRM →</a></section>
            <section class="panel settings-info-card"><div class="settings-info-icon">◷</div><h2>Event reminders</h2><p>Run <code>php artisan events:send-reminders</code> to send reminders manually. For automatic delivery, configure Laravel Scheduler to run every minute on the server.</p><p>Each registration receives at most one successful reminder.</p></section>
            <section class="panel settings-info-card"><div class="settings-info-icon">KM</div><h2>Language support</h2><p>Visitors and administrators can switch between English and Khmer using the language control in the navigation bar.</p><a href="{{ route('language.switch', 'km') }}" class="text-link">Preview Khmer interface →</a></section>
        </aside>
    </div>
@endsection
