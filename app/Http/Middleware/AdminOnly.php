<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    /** Usage: ->middleware('admin') for content editors, ->middleware('admin:full') for owners only. */
    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $user = $request->user();
        if (! $user || ! $user->canEditContent()) {
            abort(403);
        }
        if ($level === 'full' && ! $user->isAdmin()) {
            abort(403, 'Only administrators can open this section.');
        }

        return $next($request);
    }
}
