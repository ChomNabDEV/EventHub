@extends('workspace.layouts.app')
@section('title','Organization profile')@section('heading','Organization profile')
@section('content')
<div class="p07-page-heading"><div><div class="p07-eyebrow">BRAND & CONTACT</div><h1>Organization profile</h1><p>Manage the identity and contact details of your organization.</p></div></div>
<div class="p07-panel p07-form-panel"><form method="POST" action="{{ route('workspace.organization.update') }}" enctype="multipart/form-data">@csrf @method('PUT')<div class="p07-form-grid">
<label class="p07-field p07-full">Organization name<input name="name" value="{{ old('name',$organization->name) }}" required maxlength="140"></label>
<label class="p07-field">Contact email<input type="email" name="contact_email" value="{{ old('contact_email',$organization->contact_email) }}"></label>
<label class="p07-field">Contact phone<input name="contact_phone" value="{{ old('contact_phone',$organization->contact_phone) }}"></label>
<label class="p07-field p07-full">Website<input type="url" name="website" value="{{ old('website',$organization->website) }}" placeholder="https://example.com"></label>
<label class="p07-field p07-full">Organization logo<input type="file" name="logo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WebP, maximum 2 MB.</small></label>
@if($organization->logo_path)<div class="p07-logo-preview"><img src="{{ asset('storage/'.$organization->logo_path) }}" alt="Organization logo"><label><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label></div>@endif
</div><div class="p07-form-actions"><button class="p07-button p07-button-primary">Save organization profile</button></div></form></div>
@endsection
