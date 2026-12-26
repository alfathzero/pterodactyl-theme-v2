<?php

declare(strict_types=1);

namespace AlfaAdminGuard\Http\Middleware;

use AlfaAdminGuard\Support\MainAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GuardApplicationApi
{
    /**
     * Memblokir endpoint Application API sensitif untuk semua admin selain Admin Utama.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || MainAdmin::is($user)) {
            return $next($request);
        }

        if (MainAdmin::matches($request->path(), MainAdmin::APPLICATION_API_PREFIXES)) {
            MainAdmin::logDenied($request, 'application-api');

            return response()->json([
                'message' => MainAdmin::MESSAGE,
                'code' => 'AREA_SENSITIVE_FORBIDDEN',
            ], 503);
        }

        return $next($request);
    }
}
