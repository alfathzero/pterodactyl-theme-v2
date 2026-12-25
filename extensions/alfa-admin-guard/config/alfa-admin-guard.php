<?php

return [
    /*
     * ID user Admin Utama. Dibaca dari .env dengan key PANEL_MAIN_ADMIN_ID.
     * Ganti angka di .env untuk memindahkan Admin Utama tanpa ubah kode.
     */
    'main_admin_id' => (int) env('PANEL_MAIN_ADMIN_ID', 0),
];
