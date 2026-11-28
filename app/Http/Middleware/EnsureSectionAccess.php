<?php

namespace App\Http\Middleware;

use App\Services\SectionAccessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Refuses the pages, actions and data of a module section that the staff user is blocked from in
 * Users > UAR (see SectionAccessService), even when the module itself is allowed.
 */
class EnsureSectionAccess
{
    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $routeName = $route ? $route->getName() : null;
        $service = app(SectionAccessService::class);
        $section = $service->sectionForRoute($routeName);

        if (!$section) {
            return $next($request);
        }

        $user = Auth::user();
        [$module, $key] = $section;
        if (!$service->isBlocked($user, $module, $key)) {
            return $next($request);
        }

        $label = SectionAccessService::SECTIONS[$module][$key]['label'];
        $message = 'You do not have access to ' . $label . '. Please contact your account administrator.';

        if ($request->expectsJson() || $request->ajax() || !$request->isMethod('GET')) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        $fallback = $service->firstAllowedEntry($user, $module);
        $target = $fallback ? route($fallback) : route('userprofile');

        return redirect($target)->with('section_blocked', $message);
    }
}
