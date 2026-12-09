@extends('superadmin.layout')

@section('title', 'Landing settings')

@section('content')
    <div>
        <p class="text-sm font-medium text-gray-500">Public website</p>
        <h1 class="mt-1 flex items-center gap-2 text-2xl font-semibold"><x-icon name="settings" />Landing page settings</h1>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-gray-600">Set page metadata and supported analytics identifiers. Arbitrary HTML and JavaScript are intentionally not accepted.</p>
    </div>

    <form method="POST" action="{{ route('superadmin.settings.update') }}" class="mt-6 max-w-3xl space-y-4 rounded border border-gray-200 bg-white p-4">
        @csrf
        @method('PUT')

        <div>
            <label for="meta_title" class="mb-1 block text-sm font-medium">Page title</label>
            <input id="meta_title" name="meta_title" maxlength="60" required value="{{ old('meta_title', $settings['meta_title']) }}"
                class="w-full rounded border border-gray-300 px-3 py-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
            @error('meta_title') <p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="meta_description" class="mb-1 block text-sm font-medium">Meta description</label>
            <textarea id="meta_description" name="meta_description" rows="3" maxlength="160" required
                class="w-full rounded border border-gray-300 px-3 py-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">{{ old('meta_description', $settings['meta_description']) }}</textarea>
            @error('meta_description') <p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="og_image_url" class="mb-1 block text-sm font-medium">Open Graph image URL</label>
            <input id="og_image_url" name="og_image_url" type="url" value="{{ old('og_image_url', $settings['og_image_url']) }}" placeholder="https://example.com/social-card.png"
                class="w-full rounded border border-gray-300 px-3 py-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
            @error('og_image_url') <p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="google_analytics_id" class="mb-1 block text-sm font-medium">Google Analytics measurement ID</label>
            <input id="google_analytics_id" name="google_analytics_id" value="{{ old('google_analytics_id', $settings['google_analytics_id']) }}" placeholder="G-XXXXXXXXXX"
                class="w-full rounded border border-gray-300 px-3 py-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
            <p class="mt-1 text-sm text-gray-500">Only a measurement ID is accepted; the site generates Google's standard tag.</p>
            @error('google_analytics_id') <p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="meta_pixel_id" class="mb-1 block text-sm font-medium">Meta Pixel ID</label>
            <input id="meta_pixel_id" name="meta_pixel_id" value="{{ old('meta_pixel_id', $settings['meta_pixel_id']) }}"
                class="w-full rounded border border-gray-300 px-3 py-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
            <p class="mt-1 text-sm text-gray-500">Only a numeric Pixel ID is accepted; the site generates Meta's standard tag.</p>
            @error('meta_pixel_id') <p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="inline-flex items-center gap-2 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500"><x-icon name="check" size="size-4" />Save settings</button>
    </form>
@endsection
