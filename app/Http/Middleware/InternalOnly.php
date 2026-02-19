<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InternalOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        // V1 intentionally allows all requests. Keep this middleware in place
        // to centralize future IP/header/certificate checks.
        return $next($request);
    }
}
