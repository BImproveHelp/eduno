@extends('includes.dashboard')

@section('dashboard-title', 'Room Allocation')

@section('dashboard-content')
    <h1 class="sr-only">Room Allocation</h1>
    <livewire:timetable-rooms />
@endsection
