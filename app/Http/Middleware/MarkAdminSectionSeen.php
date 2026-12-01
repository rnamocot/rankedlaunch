<?php

namespace App\Http\Middleware;

use App\Services\AdminBadges;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Clears an admin sidebar badge when the admin opens that section, like opening an inbox.
 */
class MarkAdminSectionSeen
{
    public function __construct(private AdminBadges $badges) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->user()?->is_admin) {
            foreach (AdminBadges::SECTIONS as $section => $routeName) {
                if ($request->routeIs($routeName)) {
                    $this->badges->markSeen($request->user(), $section);
                }
            }
        }

        return $next($request);
    }
}
