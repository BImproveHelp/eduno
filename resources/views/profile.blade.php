@extends('includes.dashboard')

@section('dashboard-title', 'Update profile')

@section('dashboard-content')
        <div class="flex w-full flex-col gap-6">
            <header class="flex flex-col gap-3">
                <h1 class="sr-only">Update profile</h1>
                <p class="text-gray-600">Update your name or change your password. Your registered email and phone number cannot be changed.</p>
            </header>

            <form method="POST" action="{{ route('profile.update') }}" data-inline-validation class="flex flex-col gap-6">
                @csrf
                @method('PUT')
                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Personal information</legend>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="min-w-0 md:col-span-2">
                            <label for="name" class="mb-1 block text-sm text-gray-600">Name</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="255" required
                                data-validation-field class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600"
                                aria-describedby="name-error" @error('name') aria-invalid="true" @enderror>
                            <p id="name-error" role="alert" class="mt-1 text-xs text-red-600" @unless($errors->has('name')) hidden @endunless>@error('name'){{ $message }}@enderror</p>
                        </div>
                        <div class="min-w-0">
                            <label for="email" class="mb-1 block text-sm text-gray-600">Email (read-only)</label>
                            <input type="email" id="email" name="email" value="{{ $user->email }}" autocomplete="email" readonly
                                class="w-full rounded border border-gray-300 bg-gray-100 p-2 text-gray-600 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
                        </div>
                        <div class="min-w-0">
                            <label for="phone" class="mb-1 block text-sm text-gray-600">Phone number (read-only)</label>
                            <input type="tel" id="phone" name="phone" value="{{ $user->phone }}" autocomplete="tel" readonly
                                class="w-full rounded border border-gray-300 bg-gray-100 p-2 text-gray-600 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
                        </div>
                    </div>
                </fieldset>

                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Change password</legend>
                    <p id="password-hint" class="mb-4 text-sm text-gray-600">Leave these fields empty to keep your current password. A new password must have at least 8 characters.</p>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="min-w-0 md:col-span-2">
                            <label for="current_password" class="mb-1 block text-sm text-gray-600">Current password</label>
                            <input type="password" id="current_password" name="current_password" autocomplete="current-password" data-required-if="password"
                                data-validation-field class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600"
                                aria-describedby="current_password-error" @error('current_password') aria-invalid="true" @enderror>
                            <p id="current_password-error" role="alert" class="mt-1 text-xs text-red-600" @unless($errors->has('current_password')) hidden @endunless>@error('current_password'){{ $message }}@enderror</p>
                        </div>
                        <div class="min-w-0">
                            <label for="password" class="mb-1 block text-sm text-gray-600">New password</label>
                            <input type="password" id="password" name="password" autocomplete="new-password" minlength="8"
                                data-validation-field class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600"
                                aria-describedby="password-hint password-error" @error('password') aria-invalid="true" @enderror>
                            <p id="password-error" role="alert" class="mt-1 text-xs text-red-600" @unless($errors->has('password')) hidden @endunless>@error('password'){{ $message }}@enderror</p>
                        </div>
                        <div class="min-w-0">
                            <label for="password_confirmation" class="mb-1 block text-sm text-gray-600">Confirm new password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" data-required-if="password" data-match="password"
                                data-validation-field aria-describedby="password_confirmation-error"
                                class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600">
                            <p id="password_confirmation-error" role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                        </div>
                    </div>
                </fieldset>

                <div class="flex flex-wrap items-center justify-end gap-4">
                    <a href="{{ route('dashboard') }}" class="text-sm underline underline-offset-4 hover:text-gray-600">Cancel</a>
                    <button type="submit" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 sm:w-auto">Save changes</button>
                </div>
            </form>
        </div>
@endsection
