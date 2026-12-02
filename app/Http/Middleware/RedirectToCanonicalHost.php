<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('production') || ! $request->isMethodSafe()) {
            return $next($request);
        }

        $canonicalUrl = (string) config('app.canonical_url');
        $canonicalHost = parse_url($canonicalUrl, PHP_URL_HOST);
        $canonicalScheme = parse_url($canonicalUrl, PHP_URL_SCHEME) ?: 'https';

        if (! $canonicalHost || ($request->isSecure() && $request->getHost() === $canonicalHost)) {
            return $next($request);
        }

        return redirect()->to($canonicalScheme.'://'.$canonicalHost.$request->getRequestUri(), 301);
    }
}
