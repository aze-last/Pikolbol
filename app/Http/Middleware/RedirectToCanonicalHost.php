<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $appUrl = rtrim((string) config('app.url', ''), '/');
        $canonicalHost = (string) parse_url($appUrl, PHP_URL_HOST);

        if (
            $canonicalHost !== ''
            && ! app()->environment(['local', 'testing'])
            && strtolower($request->getHost()) !== strtolower($canonicalHost)
        ) {
            return redirect()->away($appUrl.$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
