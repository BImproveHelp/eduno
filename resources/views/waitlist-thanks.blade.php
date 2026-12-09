@extends('includes.main')

@section('page-title', 'Waitlist confirmed')

@section('content')
    <main class="grid min-h-dvh place-items-center bg-gray-50 px-4 py-12 text-gray-900">
        <section class="w-full max-w-xl rounded border border-gray-200 bg-white p-8 text-center shadow-sm sm:p-12"
            aria-labelledby="waitlist-heading">
            <div class="mx-auto mb-6 grid size-16 place-items-center rounded bg-gray-900 text-white" aria-hidden="true">
                <svg class="size-8" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12.5 9.5 17 19 7.5" />
                </svg>
            </div>
            <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-gray-500">Request received</p>
            <h1 id="waitlist-heading" class="text-3xl font-semibold tracking-tight">Thank you for your interest.</h1>
            <p class="mx-auto mt-4 max-w-md leading-relaxed text-gray-600">
                You are on the Eduno waitlist. Our team will review your details and contact you when your account is ready.
                No verification code is needed right now.
            </p>
            <div class="mt-8 rounded border border-gray-200 bg-gray-50 p-4 text-left">
                <h2 class="font-medium">What happens next?</h2>
                <p class="mt-1 text-sm leading-relaxed text-gray-600">
                    We will review your request before enabling access. You can return to the sign-in page once our team has
                    activated your account.
                </p>
            </div>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('home') }}"
                    class="rounded bg-gray-900 px-5 py-3 text-sm font-medium text-white hover:bg-gray-700 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
                    Back to Eduno
                </a>
                <a href="{{ route('login') }}"
                    class="rounded border border-gray-300 px-5 py-3 text-sm font-medium hover:bg-gray-50 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
                    Go to sign in
                </a>
            </div>
        </section>
    </main>
@endsection
