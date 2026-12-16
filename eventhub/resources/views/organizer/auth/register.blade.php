@extends('public.layouts.app')
@section('title', 'Create organizer account')
@section('content')
<section class="p07-auth-wrap"><div class="p07-auth-card"><div class="p07-eyebrow">EVENTHUB FOR ORGANIZERS</div><h1>Create your workspace</h1><p>Start with a free plan. Invite your team and publish your first event.</p>
@if ($errors->any())<div class="p07-alert p07-alert-error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" action="{{ route('organizer.register.store') }}" class="p07-form">@csrf
<label>Full name<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120"></label>
<label>Organization name<input name="organization_name" value="{{ old('organization_name') }}" required maxlength="140" placeholder="e.g. Mekong Events"></label>
<label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="190"></label>
<label>Password<input type="password" name="password" autocomplete="new-password" required minlength="12"><small>Use at least 12 characters.</small></label>
<label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" required minlength="12"></label>
<label class="p07-check"><input type="checkbox" name="terms" value="1" required><span>I confirm that I am authorized to create this organization.</span></label>
<button class="p07-button p07-button-primary" type="submit">Create free workspace <span>→</span></button>
</form><div class="p07-auth-footer">Already have an account? <a href="{{ route('organizer.login') }}">Sign in</a></div></div></section>
@endsection
