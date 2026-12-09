<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'siteSettings' => array_merge([
                'meta_title' => 'Eduno | Education management, in one place',
                'meta_description' => 'Bring your organisation, admissions, staff, academics, and assets together with Eduno.',
                'og_image_url' => '',
                'google_analytics_id' => '',
                'meta_pixel_id' => '',
            ], SiteSetting::query()->pluck('value', 'key')->all()),
        ]);
    }
}
