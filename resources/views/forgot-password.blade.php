@extends('includes.main')

@section('page-title', 'Forgot Password')

@section('content')
    <div class="grid min-h-dvh place-items-center bg-white p-4 text-gray-900">
        <div class="w-full max-w-sm rounded border border-gray-300 p-6">
            <form action="">
                <h1 class="mb-2 text-4xl font-bold">Forgot Password</h1>
                <p class="mb-4 text-gray-600">Please enter your email to reset your password.</p>
                <div class="mb-4">
                    <label for="email" class="block mb-1 text-sm text-gray-600">Email</label>
                    <input type="email" id="email" name="email" class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500" placeholder="e.g. example@example.com" required>
                </div>
                <div class="mb-4">
                    <p class="text-xs text-gray-500 mt-1">We will send you an email with instructions to reset your password.</p>
                </div>
                <button type="submit" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 text-gray-900 hover:bg-gray-200 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">Reset Password</button>
                <div class="mt-4 text-center text-gray-600">
                    <span class="text-sm">Remember your password? <a href="{{ route('login') }}" class="text-gray-900 underline underline-offset-4 hover:text-gray-600">Login</a></span>
                </div>
            </form>
        </div>
    </div>
@endsection
