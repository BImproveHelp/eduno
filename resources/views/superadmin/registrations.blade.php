@extends('superadmin.layout')

@section('title', 'Users')

@section('content')
    <livewire:super-admin-users :initial-search="$search" />
@endsection
