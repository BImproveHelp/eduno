@extends('includes.dashboard')

@section('dashboard-title', 'Application settings')

@section('dashboard-content')
    <h1 class="sr-only">Application settings</h1>
    @livewire('application-settings')
@endsection
