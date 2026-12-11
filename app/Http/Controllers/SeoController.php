<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $baseUrl = rtrim(Config::string('app.url'), '/');

        return response()->view('sitemap', [
            'urls' => [
                $baseUrl.route('home', [], false),
                $baseUrl.route('updates', [], false),
            ],
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $sitemapUrl = rtrim(Config::string('app.url'), '/').route('sitemap', [], false);

        return response("User-agent: *\nAllow: /\nDisallow: /superadmin/\nDisallow: /updates/latest\nDisallow: /livewire/\n\nSitemap: {$sitemapUrl}\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
