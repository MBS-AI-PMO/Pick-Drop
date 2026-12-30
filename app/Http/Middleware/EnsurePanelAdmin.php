<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanelAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user?->isPanelAdmin() || $user->isInactive()) {
            abort(403, 'Only an active admin can open this page.');
        }

        return $next($request);
    }
}
