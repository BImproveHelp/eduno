@extends('superadmin.layout')

@section('title', 'Sign in')

@section('content')
    <section class="mx-auto mt-12 max-w-md rounded border border-gray-200 bg-white p-6 sm:p-8">
        <p class="text-sm font-medium text-gray-500">Restricted access</p>
        <h1 class="mt-1 text-2xl font-semibold">Superadmin sign in</h1>
        <p class="mt-2 text-sm leading-relaxed text-gray-600">This area is for authorized site administrators only.</p>
        <form method="POST" action="{{ route('superadmin.login.store') }}" class="mt-6 grid gap-4">
            @csrf
            <div>
                <label for="username" class="mb-1 block text-sm font-medium">Username</label>
                <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required
                    class="w-full rounded border border-gray-300 px-3 py-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500"
                    @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                @error('username') <p id="username-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required
                    class="w-full rounded border border-gray-300 px-3 py-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500"
                    @error('username') aria-invalid="true" @enderror>
            </div>
            <button type="submit" class="rounded bg-gray-900 px-4 py-2.5 font-medium text-white hover:bg-gray-700 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">Sign in</button>
        </form>
    </section>
@endsection
