<?php

namespace App\Http\Middleware;

use App\Models\SiteVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackSiteVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->isSuccessful()) {
            $now = now();
            $visitorHash = hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'));

            SiteVisit::query()->upsert([[
                'visitor_hash' => $visitorHash,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['visitor_hash'], ['last_seen_at', 'updated_at']);
        }

        return $response;
    }
}
