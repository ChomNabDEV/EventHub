@extends('admin.layouts.app')

@section('title', 'Create event')
@section('breadcrumb', 'Events / Create')

@section('content')
    <div class="page-heading"><span class="eyebrow">MAKE SOMETHING HAPPEN</span><h1>Create an event</h1><p>Give your event a clear identity and the details guests need.</p></div>
    @include('admin.events._form', ['formMode' => 'create'])
@endsection
