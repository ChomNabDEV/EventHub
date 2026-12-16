@extends('admin.layouts.app')

@section('title', 'Edit event')
@section('breadcrumb', 'Events / Edit')

@section('content')
    <div class="page-heading heading-with-action"><div><span class="eyebrow">EVENT CONFIGURATION</span><h1>Edit event</h1><p>Update the details for <strong>{{ $event->title }}</strong>.</p></div><a href="{{ route('admin.events.index') }}" class="button button-secondary">← Back to events</a></div>
    @include('admin.events._form', ['formMode' => 'edit'])
@endsection
