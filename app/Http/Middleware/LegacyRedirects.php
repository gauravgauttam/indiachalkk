<?php

namespace App\Http\Middleware;

use App\Models\NotFoundLog;
use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Global middleware (runs before routing):
 *  - 301s every URL listed in Admin → Redirects (seeded with the old WordPress structure)
 *  - removes the trailing slash old WordPress URLs carry, in a single hop
 *  - records remaining 404s so they can be mapped later in Admin → Migration & 404s
 */
class LegacyRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->is('admin', 'admin/*')) {
            $raw = $request->getPathInfo();
            $query = $request->getQueryString();

            try {
                $map = Redirect::map();
            } catch (\Throwable) {
                $map = []; // database not ready yet (fresh install)
            }

            $path = Redirect::normalise($raw);
            if (isset($map[$path])) {
                [$id, $to, $code] = $map[$path];
                try {
                    Redirect::whereKey($id)->increment('hits', 1, ['last_hit_at' => now()]);
                } catch (\Throwable) {
                    // counting hits is optional
                }
                if ((int) $code === 410) {
                    return response('This page has been permanently removed.', 410);
                }

                return redirect()->to($to.($query && ! str_contains($to, '?') ? '?'.$query : ''), (int) $code);
            }

            if ($raw !== '/' && str_ends_with($raw, '/')) {
                // Collapse leading slashes so "//evil.example/" can never become an off-site redirect.
                $clean = '/'.ltrim(rtrim($raw, '/'), '/\\');

                return redirect()->to(url($clean).($query ? '?'.$query : ''), 301);
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() === 404 && $request->isMethod('GET') && ! $request->is('admin', 'admin/*', 'storage/*')) {
            NotFoundLog::record($request->getPathInfo(), $request->headers->get('referer'));
        }

        return $response;
    }
}
