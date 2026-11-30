@extends('includes.dashboard')

@section('page-title', \App\Livewire\AcademicContent::pageTitle($resource))
@section('dashboard-title', str($resource)->replace('-', ' ')->title())

@section('dashboard-content')
    <h1 class="sr-only">{{ str($resource)->replace('-', ' ')->title() }}</h1>
    <livewire:academic-content :resource="$resource" />
@endsection
