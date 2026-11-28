<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages shown to a logged-in user (subscriber, staff, admin or affiliate) must not be kept by the
 * browser. Without this, pressing Back after logging out showed the cached logged-in page again,
 * as if the user were still signed in. With no-store the browser asks the server instead, and a
 * logged-out user is sent to the login page.
 */
class PreventBackHistory
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!$response instanceof Response || !$this->isLoggedIn()) {
            return $response;
        }

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        return $response;
    }

    private function isLoggedIn(): bool
    {
        try {
            return Auth::guard('web')->check() || Auth::guard('affiliates')->check();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
