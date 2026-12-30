<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * URL halaman modul tidak lagi memakai awalan /dashboard.
 *   /dashboard/hrd/divisi  ->  /hrd/divisi
 * url_module (beranda modul, /dashboard/hrd) tidak diubah.
 * Hanya baris dengan dua segmen atau lebih yang diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            UPDATE master_menu
            SET url_menu = regexp_replace(url_menu, '^/dashboard/', '/')
            WHERE url_menu LIKE '/dashboard/%/%'
        ");
    }

    public function down(): void
    {
        // Kembalikan awalan /dashboard hanya untuk menu yang URL-nya diawali slug modulnya.
        DB::statement("
            UPDATE master_menu AS m
            SET url_menu = '/dashboard' || m.url_menu
            FROM master_module AS md
            WHERE md.kd_module = m.kd_module
              AND m.url_menu LIKE substr(md.url_module, 11) || '/%'
              AND m.url_menu NOT LIKE '/dashboard/%'
        ");
    }
};
