@extends('includes.dashboard')

@section('dashboard-title', $organisation ? 'Organisation information' : 'Complete registration')

@section('dashboard-content')
        <div class="flex w-full flex-col gap-6">
            <header class="flex flex-col gap-3">
                <h1 class="sr-only">{{ $organisation ? 'Organisation information' : 'Complete registration' }}</h1>
                <p class="text-gray-600">Tell us about your organisation. Fields marked * are required. Saving these details unlocks your dashboard.</p>
            </header>

            @if ($errors->any())
                <div role="alert" class="rounded border border-gray-300 p-4 text-sm">
                    <p class="font-semibold">Please correct the highlighted fields.</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('organisation.update') }}" enctype="multipart/form-data" data-inline-validation class="flex flex-col gap-6">
                @csrf
                @method('PUT')
                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Organisation details</legend>
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-organisation-field name="organization_name" label="Organisation name" required :value="$organisation?->getAttribute('organization_name')" />
                        <x-organisation-field name="organization_type" label="Organisation type" required :value="$organisation?->getAttribute('organization_type')" hint="For example, school, training institute or company." />
                        <x-organisation-field name="website_url" label="Official website" type="url" :value="$organisation?->getAttribute('website_url')" hint="Use a complete URL starting with https:// or http://." />
                        <div class="min-w-0">
                            <label id="organization-logo-label" for="organization_logo" class="mb-1 block text-sm text-gray-600">Organisation logo</label>
                            <input type="file" id="organization_logo" name="organization_logo" accept="image/jpeg,image/png,image/webp"
                                data-filepond data-label-id="organization-logo-label" class="w-full rounded border border-gray-300 p-2 text-sm focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600 aria-invalid:focus:outline-red-600"
                                aria-describedby="logo-hint organization_logo-error" @error('organization_logo') aria-invalid="true" @enderror>
                            <p data-filepond-status role="alert" class="mt-1 text-xs text-red-600" hidden></p>
                            <p id="logo-hint" class="mt-1 text-xs text-gray-500">JPG, PNG or WebP, up to 2 MB. Leave empty to keep the current logo.</p>
                            <p id="organization_logo-error" role="alert" class="mt-1 text-xs text-red-600" @unless($errors->has('organization_logo')) hidden @endunless>@error('organization_logo'){{ $message }}@enderror</p>
                            @if ($organisation?->organization_logo)
                                <img src="{{ route('organisation.logo') }}" alt="Current organisation logo" class="mt-3 size-16 rounded border border-gray-300 object-contain">
                            @endif
                        </div>
                        <x-organisation-field name="about_organization" label="About organisation" type="textarea" :value="$organisation?->getAttribute('about_organization')" class="md:col-span-2" />
                    </div>
                </fieldset>

                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Registration numbers</legend>
                    <p class="mb-4 text-sm text-gray-600">Optional. Provide the registration numbers that apply to your organisation.</p>
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-organisation-field name="pan_number" label="PAN number" :value="$organisation?->getAttribute('pan_number')" hint="10 characters, for example ABCDE1234F." />
                        <x-organisation-field name="gstin_number" label="GSTIN" :value="$organisation?->getAttribute('gstin_number')" hint="Enter the 15-character GST identification number." />
                        <x-organisation-field name="msme_registration_number" label="MSME registration number" :value="$organisation?->getAttribute('msme_registration_number')" />
                        <x-organisation-field name="iso_certificate_number" label="ISO certificate number" :value="$organisation?->getAttribute('iso_certificate_number')" />
                    </div>
                </fieldset>

                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Contact information</legend>
                    <p class="mb-4 text-sm text-gray-600">Phone numbers should contain 7 to 15 digits, optionally starting with +.</p>
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-organisation-field name="official_email" label="Official email" type="email" required :value="$organisation?->getAttribute('official_email')" />
                        <x-organisation-field name="phone_number" label="Phone number" type="tel" required :value="$organisation?->getAttribute('phone_number')" />
                        <x-organisation-field name="alternative_phone_number" label="Alternative phone number" type="tel" :value="$organisation?->getAttribute('alternative_phone_number')" />
                        <x-organisation-field name="whatsapp_number" label="WhatsApp number" type="tel" :value="$organisation?->getAttribute('whatsapp_number')" />
                        <x-organisation-field name="contact_person_name" label="Contact person name" required :value="$organisation?->getAttribute('contact_person_name')" />
                        <x-organisation-field name="contact_person_phone" label="Contact person phone" type="tel" required :value="$organisation?->getAttribute('contact_person_phone')" />
                    </div>
                </fieldset>

                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Address</legend>
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-organisation-field name="address_line_1" label="Full address" type="textarea" required :value="$organisation?->getAttribute('address_line_1')" class="md:col-span-2" />
                        <x-organisation-field name="district" label="District" required :value="$organisation?->getAttribute('district')" />
                        <x-organisation-field name="state" label="State" required :value="$organisation?->getAttribute('state')" />
                        <x-organisation-field name="country" label="Country" required :value="$organisation?->getAttribute('country')" />
                        <x-organisation-field name="postal_code" label="Postal code" required :value="$organisation?->getAttribute('postal_code')" />
                        <x-organisation-field name="google_map_url" label="Google Maps URL" type="url" :value="$organisation?->getAttribute('google_map_url')" class="md:col-span-2" />
                    </div>
                </fieldset>

                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Social links</legend>
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-organisation-field name="facebook_url" label="Facebook URL" type="url" :value="$organisation?->getAttribute('facebook_url')" />
                        <x-organisation-field name="instagram_url" label="Instagram URL" type="url" :value="$organisation?->getAttribute('instagram_url')" />
                        <x-organisation-field name="x_twitter_url" label="X / Twitter URL" type="url" :value="$organisation?->getAttribute('x_twitter_url')" />
                        <x-organisation-field name="linkedin_url" label="LinkedIn URL" type="url" :value="$organisation?->getAttribute('linkedin_url')" />
                        <x-organisation-field name="youtube_url" label="YouTube URL" type="url" :value="$organisation?->getAttribute('youtube_url')" />
                    </div>
                </fieldset>

                <fieldset class="min-w-0 rounded border border-gray-300 p-4 sm:p-6">
                    <legend class="px-2 text-xl font-semibold">Opening hours</legend>
                    <p class="mb-4 text-sm text-gray-600">Optional. If provided, enter both opening and closing times.</p>
                    <div class="grid gap-4 md:grid-cols-2">
                        <x-organisation-field name="opening_time" label="Opening time" type="time" :value="substr($organisation?->opening_time ?? '', 0, 5)" />
                        <x-organisation-field name="closing_time" label="Closing time" type="time" :value="substr($organisation?->closing_time ?? '', 0, 5)" />
                    </div>
                </fieldset>

                <div class="flex flex-wrap items-center justify-end gap-4">
                    <a href="{{ route('dashboard') }}" class="text-sm underline underline-offset-4 hover:text-gray-600">Cancel</a>
                    <button type="submit" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 sm:w-auto">
                        {{ $organisation ? 'Save organisation information' : 'Save and complete registration' }}
                    </button>
                </div>
            </form>
        </div>
@endsection
