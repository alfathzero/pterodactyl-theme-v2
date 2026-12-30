<?php

declare(strict_types=1);

namespace AlfaMaintenance\Http\Middleware;

use AlfaMaintenance\Support\Maintenance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceLock
{
    /**
     * Kunci akses panel saat maintenance aktif.
     *
     * Aturan:
     * - Wings / daemon API (/api/remote) tidak pernah diblok.
     * - Halaman maintenance, aset, endpoint lagu login, dan login admin tersembunyi tetap terbuka.
     * - Admin bypass dan IP whitelist tetap punya akses penuh (web + API).
     * - Selain itu: web dibalas halaman maintenance 503, API dibalas JSON 503.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = trim($request->path(), '/');

        // Wings harus tetap hidup supaya server tidak ikut mati.
        if ($path === 'api/remote' || str_starts_with($path, 'api/remote/')) {
            return $next($request);
        }

        if (! Maintenance::enabled()) {
            if (Maintenance::isAdminSurface($path)) {
                $user = $request->user();
                if ($user !== null && ! Maintenance::isBypassAdmin($user)) {
                    return $this->denyAdmin($request);
                }
            }

            return $next($request);
        }

        // Halaman maintenance, endpoint login admin, dan lagu login tetap reachable.
        if (Maintenance::isExemptPath($path)) {
            return $next($request);
        }

        // Admin bypass (sesudah auth middleware/session) dapat akses penuh.
        $user = $request->user();
        if ($user !== null && Maintenance::isBypassAdmin($user)) {
            return $next($request);
        }

        if (Maintenance::allowsIp((string) $request->ip())) {
            return $next($request);
        }

        if ($path === 'api' || str_starts_with($path, 'api/')) {
            return $this->jsonResponse();
        }

        if ($request->expectsJson() || $request->ajax()) {
            return $this->jsonResponse();
        }

        return response()->view('ext-alfa-maintenance::maintenance', Maintenance::viewData(), Response::HTTP_SERVICE_UNAVAILABLE);
    }

    private function jsonResponse(): Response
    {
        return response()->json([
            'error' => 'Panel sedang dalam pemeliharaan.',
            'maintenance' => Maintenance::viewData(),
        ], Response::HTTP_SERVICE_UNAVAILABLE);
    }

    private function denyAdmin(Request $request): Response
    {
        if ($request->expectsJson() || $request->ajax() || str_starts_with(trim($request->path(), '/'), 'api/')) {
            return response()->json(['message' => 'Akses ditolak.'], Response::HTTP_FORBIDDEN);
        }

        return response()->view('ext-alfa-maintenance::forbidden', [], Response::HTTP_FORBIDDEN);
    }
}
