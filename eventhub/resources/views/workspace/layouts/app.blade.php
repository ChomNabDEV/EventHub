<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace') · {{ $currentOrganization?->name ?? 'EventHub' }}</title>
    <script>(()=>{try{const s=localStorage.getItem('eventhub-theme');const d=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.dataset.theme=s||(d?'dark':'light')}catch(e){document.documentElement.dataset.theme='light'}})();</script>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="app-body p07-body"><div class="p07-shell">
<aside class="p07-sidebar"><a class="brand sidebar-brand" href="{{ route('workspace.dashboard') }}"><span class="brand-mark">E</span><span>Event<span class="brand-muted">Hub</span></span></a>
<div class="p07-org-chip"><span class="p07-org-avatar">{{ mb_substr($currentOrganization->name,0,1) }}</span><span><strong>{{ $currentOrganization->name }}</strong><small>Organizer workspace</small></span></div>
@if(($userOrganizations ?? collect())->count() > 1)<form method="POST" action="{{ route('workspace.switch-organization') }}" class="p07-switch-form">@csrf<label for="organization_id">Switch organization</label><select id="organization_id" name="organization_id" onchange="this.form.submit()">@foreach($userOrganizations as $org)<option value="{{ $org->id }}" @selected($org->id === $currentOrganization->id)>{{ $org->name }}</option>@endforeach</select></form>@endif
<div class="workspace-label">ORGANIZATION</div><nav class="sidebar-nav">
<a class="nav-link {{ request()->routeIs('workspace.dashboard')?'active':'' }}" href="{{ route('workspace.dashboard') }}"><span class="nav-icon">▦</span>Overview</a>
<a class="nav-link {{ request()->routeIs('workspace.events.*')?'active':'' }}" href="{{ route('workspace.events.index') }}"><span class="nav-icon">▣</span>My events</a>
<a class="nav-link {{ request()->routeIs('workspace.registrations.*')?'active':'' }}" href="{{ route('workspace.registrations.index') }}"><span class="nav-icon">♧</span>Attendees</a>
<a class="nav-link {{ request()->routeIs('workspace.analytics.*')?'active':'' }}" href="{{ route('workspace.analytics.index') }}"><span class="nav-icon">▥</span>Analytics</a>
@if(in_array($currentOrganizationRole,['owner','admin','manager','viewer'],true))<a class="nav-link {{ request()->routeIs('workspace.revenue.*')?'active':'' }}" href="{{ route('workspace.revenue.index') }}"><span class="nav-icon">＄</span>Event income</a>@endif
@if(in_array($currentOrganizationRole,['owner','admin'],true))<a class="nav-link {{ request()->routeIs('workspace.members.*')?'active':'' }}" href="{{ route('workspace.members.index') }}"><span class="nav-icon">◎</span>Team members</a>@endif
@if($currentOrganizationRole==='owner')<a class="nav-link {{ request()->routeIs('workspace.organization.*')?'active':'' }}" href="{{ route('workspace.organization.edit') }}"><span class="nav-icon">◇</span>Organization profile</a><a class="nav-link {{ request()->routeIs('workspace.billing.*')?'active':'' }}" href="{{ route('workspace.billing.index') }}"><span class="nav-icon">▤</span>Plans & billing</a>@endif
<a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener"><span class="nav-icon">↗</span>Public website</a>
</nav><div class="p07-sidebar-bottom"><div class="sidebar-profile"><div class="avatar">{{ mb_substr(auth()->user()->name,0,1) }}</div><div class="profile-copy"><strong>{{ auth()->user()->name }}</strong><span>{{ ucfirst($currentOrganizationRole) }}</span></div><form method="POST" action="{{ route('organizer.logout') }}">@csrf<button class="icon-button logout-button" type="submit" title="Sign out">↗</button></form></div></div></aside>
<div class="p07-main"><header class="p07-topbar"><div><small>ORGANIZER WORKSPACE</small><strong>@yield('heading','Overview')</strong></div><div class="p07-topbar-actions"><a class="language-toggle" href="{{ route('language.switch', app()->getLocale()==='km'?'en':'km') }}">{{ app()->getLocale()==='km'?'EN':'ខ្មែរ' }}</a><button class="theme-toggle" type="button" data-theme-toggle><span data-theme-icon>☾</span><span data-theme-label>Dark mode</span></button><span class="p07-user-dot">{{ mb_substr(auth()->user()->name,0,1) }}</span></div></header>
<main class="p07-content">@if(session('success'))<div class="alert alert-success">✓ {{ session('success') }}</div>@endif @if(session('error'))<div class="alert alert-error">! {{ session('error') }}</div>@endif @if($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif @yield('content')</main><footer class="p07-footer">© {{ now()->year }} EventHub · {{ $currentOrganization->name }}</footer></div>
</div></body></html>
