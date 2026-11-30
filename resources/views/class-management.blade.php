@extends('includes.dashboard')

@section('dashboard-title', ucfirst($resource))

@section('dashboard-content')
    <h1 class="sr-only">{{ ucfirst($resource) }}</h1>
    <livewire:class-management :resource="$resource" />
@endsection
