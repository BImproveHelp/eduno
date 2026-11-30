@extends('includes.main')

@section('page-title', 'Login')

@section('content')
    <div class="grid min-h-dvh place-items-center bg-white p-4 text-gray-900">
        <div class="w-full max-w-sm rounded border border-gray-300 p-6">
            <form method="POST" action="{{ route('login.store') }}" data-inline-validation>
                @csrf
                <h1 class="mb-2 text-4xl font-bold">Login</h1>
                <p class="mb-4 text-gray-600">Please enter your credentials to login.</p>
                @if (session('status'))
                    <p role="status" class="mb-4 rounded border border-gray-300 p-2 text-sm text-gray-600">{{ session('status') }}</p>
                @endif
                <div class="mb-4">
                    <label for="email" class="block mb-1 text-sm text-gray-600">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600" placeholder="e.g. example@example.com" required aria-describedby="email-error" @error('email') aria-invalid="true" @enderror>
                    <p id="email-error" role="alert" class="mt-1 text-xs text-red-600" @unless($errors->has('email')) hidden @endunless>@error('email'){{ $message }}@enderror</p>
                </div>
                <div class="mb-4">
                    <label for="password" class="block mb-1 text-sm text-gray-600">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600" required aria-describedby="password-error" @error('password') aria-invalid="true" @enderror>
                    <p id="password-error" role="alert" class="mt-1 text-xs text-red-600" @unless($errors->has('password')) hidden @endunless>@error('password'){{ $message }}@enderror</p>
                </div>
                <div class="flex flex-wrap justify-between gap-x-3">
                    <div class="mb-4">
                        <label for="remember" class="inline-flex items-center text-sm">
                            <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember')) class="size-4 rounded border-gray-300 accent-gray-600">
                            <span class="ml-2">Remember me</span>
                        </label>
                    </div>
                    <div class="mb-4">
                        <a href="{{ route('forgot-password') }}" class="text-sm text-gray-900 underline underline-offset-4 hover:text-gray-600">Forgot your password?</a>
                    </div>
                </div>
                @error('remember') <p role="alert" class="mb-4 text-xs text-gray-600">{{ $message }}</p> @enderror
                <button type="submit" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 text-gray-900 hover:bg-gray-200 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">Login</button>
                <div class="mt-3">
                    <button type="button" disabled aria-describedby="google-signin-hint" class="w-full rounded border border-gray-300 bg-white p-2 text-gray-500">Sign in with Google</button>
                    <p id="google-signin-hint" class="mt-1 text-center text-xs text-gray-500">Google sign-in is not available yet.</p>
                </div>
                <div class="mt-4 text-center text-gray-600">
                    <span class="text-sm">Don't have an account? <a href="{{ route('register') }}" class="text-gray-900 underline underline-offset-4 hover:text-gray-600">Register</a></span>
                </div>
            </form>
        </div>
    </div>
@endsection
