<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * List filters are always single values. A link such as ?search[]=x is
 * malformed, so its array values are ignored instead of crashing the page.
 */
class IgnoreArrayFilters
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            foreach ($request->query->all() as $key => $value) {
                if (is_array($value)) {
                    $request->query->remove($key);
                }
            }
        }

        return $next($request);
    }
}
