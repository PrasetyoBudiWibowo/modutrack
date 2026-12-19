<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE OR REPLACE VIEW v_karyawan_saat_ini AS
            SELECT
                k.kd_karyawan,
                k.nomor_induk,
                k.nama_lengkap,
                k.nama_panggilan,
                k.no_hp,
                k.status AS status_data,
                sk.kd_status_kerja,
                sk.status_kerja,
                sk.tgl_mulai AS tgl_mulai_status_kerja,
                p.kd_penempatan,
                p.kd_perusahaan,
                p.kd_divisi,
                p.kd_departemen,
                p.kd_jabatan,
                p.tgl_mulai AS tgl_mulai_penempatan,
                a.kd_atasan,
                c.kd_kontrak,
                c.kd_jenis_kontrak,
                c.tgl_mulai AS tgl_mulai_kontrak,
                c.tgl_selesai AS tgl_akhir_kontrak
            FROM master_karyawan k
            LEFT JOIN LATERAL (
                SELECT s.kd_status_kerja, s.status_kerja, s.tgl_mulai
                FROM karyawan_status_kerja s
                WHERE s.kd_karyawan = k.kd_karyawan
                    AND s.dibatalkan = 'TIDAK'
                    AND s.tgl_mulai <= CURRENT_DATE
                    AND (s.tgl_selesai IS NULL OR s.tgl_selesai >= CURRENT_DATE)
                ORDER BY s.tgl_mulai DESC
                LIMIT 1
            ) sk ON TRUE
            LEFT JOIN LATERAL (
                SELECT x.kd_penempatan, x.kd_perusahaan, x.kd_divisi, x.kd_departemen, x.kd_jabatan, x.tgl_mulai
                FROM karyawan_penempatan x
                WHERE x.kd_karyawan = k.kd_karyawan
                    AND x.sifat = 'UTAMA'
                    AND x.dibatalkan = 'TIDAK'
                    AND x.tgl_mulai <= CURRENT_DATE
                    AND (x.tgl_selesai IS NULL OR x.tgl_selesai >= CURRENT_DATE)
                ORDER BY x.tgl_mulai DESC
                LIMIT 1
            ) p ON TRUE
            LEFT JOIN LATERAL (
                SELECT y.kd_atasan
                FROM karyawan_atasan y
                WHERE y.kd_karyawan = k.kd_karyawan
                    AND y.dibatalkan = 'TIDAK'
                    AND y.tgl_mulai <= CURRENT_DATE
                    AND (y.tgl_selesai IS NULL OR y.tgl_selesai >= CURRENT_DATE)
                ORDER BY y.tgl_mulai DESC
                LIMIT 1
            ) a ON TRUE
            LEFT JOIN LATERAL (
                SELECT z.kd_kontrak, z.kd_jenis_kontrak, z.tgl_mulai, z.tgl_selesai
                FROM karyawan_kontrak z
                WHERE z.kd_karyawan = k.kd_karyawan
                    AND z.dibatalkan = 'TIDAK'
                    AND z.tgl_efektif <= CURRENT_DATE
                    AND (z.tgl_selesai IS NULL OR z.tgl_selesai >= CURRENT_DATE)
                ORDER BY z.tgl_efektif DESC
                LIMIT 1
            ) c ON TRUE");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_karyawan_saat_ini');
    }
};
