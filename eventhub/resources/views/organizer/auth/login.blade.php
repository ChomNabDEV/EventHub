@extends('public.layouts.app')
@section('title', 'Organizer sign in')
@section('content')
<section class="p07-auth-wrap"><div class="p07-auth-card"><div class="p07-eyebrow">ORGANIZER PORTAL</div><h1>Welcome back</h1><p>Sign in to manage your organization and events.</p>
@if ($errors->any())<div class="p07-alert p07-alert-error">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" action="{{ route('organizer.login.store') }}" class="p07-form">@csrf
<label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<label class="p07-check"><input type="checkbox" name="remember" value="1"><span>Remember me</span></label>
<button class="p07-button p07-button-primary" type="submit">Sign in <span>→</span></button>
</form><div class="p07-auth-footer">New to EventHub? <a href="{{ route('organizer.register') }}">Create a workspace</a></div></div></section>
@endsection
