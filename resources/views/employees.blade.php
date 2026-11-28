@extends('includes.dashboard')

@php
    $title = match ($category) {
        'teaching' => 'Teachers',
        'non_teaching' => 'Non-Teaching Staff',
        'contractual' => 'Contract Staff',
    };
@endphp
@section('dashboard-title', $title)

@section('dashboard-content')
    <h1 class="sr-only">{{ $title }}</h1>
    <livewire:employees :category="$category" />
@endsection
