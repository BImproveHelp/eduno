@extends('includes.main')

@section('page-title', 'Register')

@section('content')
    <div class="grid min-h-dvh place-items-center bg-white p-4 text-gray-900">
        <div class="w-full max-w-sm rounded border border-gray-300 p-6 md:max-w-2xl md:p-8">
            <form method="POST" action="{{ route('register.store') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-x-6">
                @csrf
                <div class="md:col-span-2">
                    <h1 class="mb-2 text-4xl font-bold">Register</h1>
                    <p class="text-gray-600">Registration is currently managed through our waitlist. Submit your details and our team will review your request before activating your account.</p>
                </div>
                <div class="min-w-0">
                    <label for="name" class="block mb-1 text-sm text-gray-600">Name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500" placeholder="e.g. John Doe" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name') <p id="name-error" role="alert" class="mt-1 text-xs text-gray-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="email" class="block mb-1 text-sm text-gray-600">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500" placeholder="e.g. example@example.com" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email') <p id="email-error" role="alert" class="mt-1 text-xs text-gray-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0 md:col-span-2">
                    <label for="phone" class="block mb-1 text-sm text-gray-600">Phone</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500" placeholder="e.g. +15551234567" required aria-describedby="phone-hint @error('phone') phone-error @enderror" @error('phone') aria-invalid="true" @enderror>
                    <p id="phone-hint" class="mt-1 text-xs text-gray-500">Enter 7 to 15 digits, optionally starting with +.</p>
                    @error('phone') <p id="phone-error" role="alert" class="mt-1 text-xs text-gray-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="password" class="block mb-1 text-sm text-gray-600">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500" required aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                    <p id="password-hint" class="text-xs text-gray-500 mt-1">Password must be at least 8 characters long.</p>
                    @error('password') <p id="password-error" role="alert" class="mt-1 text-xs text-gray-600">{{ $message }}</p> @enderror
                </div>
                <div class="min-w-0">
                    <label for="password_confirmation" class="block mb-1 text-sm text-gray-600">Confirm Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500" required>
                </div>
                <div class="flex flex-col gap-3 md:col-span-2">
                    <button type="submit" class="w-full cursor-pointer rounded border border-gray-900 bg-gray-900 p-2 font-medium text-white hover:bg-gray-700 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">Join the waitlist</button>
                    <div>
                        <button type="button" disabled aria-describedby="google-signin-hint" class="w-full rounded border border-gray-300 bg-white p-2 text-gray-500">Sign in with Google</button>
                        <p id="google-signin-hint" class="mt-1 text-center text-xs text-gray-500">Google sign-in is not available yet.</p>
                    </div>
                </div>
                <div class="text-center text-gray-600 md:col-span-2">
                    <span class="text-sm">Already have an account? <a href="{{ route('login') }}" class="text-gray-900 underline underline-offset-4 hover:text-gray-600">Login</a></span>
                </div>
            </form>
        </div>
    </div>
@endsection
