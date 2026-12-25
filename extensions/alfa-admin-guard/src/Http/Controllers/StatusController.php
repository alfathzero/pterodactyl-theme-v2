<?php

declare(strict_types=1);

namespace AlfaAdminGuard\Http\Controllers;

use AlfaAdminGuard\Support\MainAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatusController
{
    /**
     * Status untuk UI: apakah user login adalah Admin Utama.
     * Tidak mengembalikan ID user.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'main_admin' => MainAdmin::is($request->user()),
        ]);
    }
}
