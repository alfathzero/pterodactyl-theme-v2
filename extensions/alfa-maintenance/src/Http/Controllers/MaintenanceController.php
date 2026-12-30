<?php

declare(strict_types=1);

namespace AlfaMaintenance\Http\Controllers;

use AlfaMaintenance\Support\Maintenance;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceController
{
    /**
     * Render halaman maintenance publik (503 saat aktif, 200 saat nonaktif/preview).
     */
    public function page(): Response
    {
        $status = Maintenance::enabled() ? Response::HTTP_SERVICE_UNAVAILABLE : Response::HTTP_OK;

        return response()
            ->view('ext-alfa-maintenance::maintenance', Maintenance::viewData(), $status)
            ->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Cache-Control', 'no-store');
    }
}
