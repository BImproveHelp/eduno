@extends('includes.main')

@section('page-title', 'Online Admission Application')

@section('content')
    <main class="min-h-dvh bg-white text-gray-900">
        <livewire:public-application :slug="$slug" />
    </main>
@endsection
