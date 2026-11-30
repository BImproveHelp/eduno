@extends('includes.dashboard')

@section('dashboard-title', $title)

@section('dashboard-content')
    <h1 class="sr-only">{{ $title }}</h1>
    @livewire($component, $parameters)
@endsection
