<?php

return [
    /*
     * ID user Admin Utama. Dibaca dari .env dengan key PANEL_MAIN_ADMIN_ID.
     * Admin Utama bisa melihat semua server; root_admin lain hanya server miliknya.
     * Nilai kosong atau <= 0 membuat semua root_admin dibatasi ke server sendiri.
     */
    'main_admin_id' => (int) env('PANEL_MAIN_ADMIN_ID', 0),
];
