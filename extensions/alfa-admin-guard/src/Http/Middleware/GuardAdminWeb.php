<?php

declare(strict_types=1);

namespace AlfaAdminGuard\Http\Middleware;

use AlfaAdminGuard\Support\MainAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GuardAdminWeb
{
    /**
     * Memblokir halaman admin area sensitif untuk semua admin selain Admin Utama.
     * Guest dibiarkan lanjut ke SPA login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || MainAdmin::is($user)) {
            return $next($request);
        }

        if (in_array($request->method(), ['GET', 'HEAD'], true)
            && MainAdmin::matches($request->path(), MainAdmin::UI_PREFIXES)) {
            MainAdmin::logDenied($request, 'web');

            return response()->view('ext-alfa-admin-guard::lock', [
                'message' => MainAdmin::MESSAGE,
            ], 503);
        }

        return $next($request);
    }
}
