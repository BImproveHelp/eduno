<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        $routeName = $request->route()?->getName();

        if ($user instanceof User && \is_string($routeName) && ! $user->canUseRoute($routeName)) {
            return redirect()->route('settings.application')
                ->with('status', 'That module is turned off. Select it in Application settings to use it again.');
        }

        return $next($request);
    }
}
