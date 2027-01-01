<?php

declare(strict_types=1);

namespace AlfaAdminGuard\Http\Middleware;

use AlfaAdminGuard\Support\MainAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GuardAdminApi
{
    /**
     * Memblokir API admin area sensitif untuk semua admin selain Admin Utama.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || MainAdmin::is($user)) {
            return $next($request);
        }

        $path = trim($request->path(), '/');

        if (MainAdmin::matches($path, MainAdmin::API_PREFIXES)) {
            $isRead = in_array($request->method(), ['GET', 'HEAD'], true);
            $isNodeConfig = (bool) preg_match('#^api/admin/nodes/[^/]+/configuration$#', $path);

            if ($isRead && ! $isNodeConfig && MainAdmin::matches($path, MainAdmin::API_READ_ALLOWED_PREFIXES)) {
                return $next($request);
            }

            MainAdmin::logDenied($request, 'api');

            return response()->json([
                'message' => MainAdmin::MESSAGE,
                'code' => 'AREA_SENSITIVE_FORBIDDEN',
            ], 503);
        }

        return $next($request);
    }
}
