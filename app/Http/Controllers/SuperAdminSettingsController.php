<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuperAdminSettingsController extends Controller
{
    private const DEFAULTS = [
        'meta_title' => 'Eduno | Education management, in one place',
        'meta_description' => 'Bring your organisation, admissions, staff, academics, and assets together with Eduno.',
        'og_image_url' => '',
        'google_analytics_id' => '',
        'meta_pixel_id' => '',
    ];

    public function edit(): View
    {
        $settings = SiteSetting::query()->pluck('value', 'key')->all();

        return view('superadmin.settings', [
            'settings' => array_merge(self::DEFAULTS, $settings),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'meta_title' => ['required', 'string', 'max:60'],
            'meta_description' => ['required', 'string', 'max:160'],
            'og_image_url' => [
                'nullable',
                'url',
                'max:2048',
                'regex:/^https:\/\/.+/i',
            ],
            'google_analytics_id' => ['nullable', 'regex:/^G-[A-Z0-9]{6,20}$/i'],
            'meta_pixel_id' => ['nullable', 'regex:/^[0-9]{5,20}$/'],
        ]);

        foreach (self::DEFAULTS as $key => $default) {
            SiteSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => trim((string) ($data[$key] ?? ''))],
            );
        }

        return back()->with('status', 'Landing page settings saved.');
    }
}
