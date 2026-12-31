<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Helper\PlatformAkses;
use App\Models\tbl_user;
use App\Service\Concerns\RunsInTransaction;

/** Mengatur platform (web, android) yang boleh dipakai login oleh sebuah akun. */
class AksesPlatformService
{
    use RunsInTransaction;

    public function ubah(string $kdUser, array $data, $actor): array
    {
        $log = AppLogger::getLogger('UBAH-AKSES-PLATFORM');

        $log->info('<=== MULAI MASUK AksesPlatformService =====>');

        $hasil = $this->transaksi('ubahAksesPlatform', function () use ($kdUser, $data, $actor, $log) {
            $target = tbl_user::where('kd_user', $kdUser)->lockForUpdate()->first();

            $this->pastikan($target, 'User tidak ditemukan', 404);
            $this->pastikan($target->kd_user !== $actor->kd_user, 'Anda tidak dapat mengubah akun sendiri');
            $this->pastikan((int) $target->level_user_id !== 1, 'Akun super admin tidak dapat dibatasi platformnya');
            $this->pastikan(
                in_array($target->status_user, ['ACTIVE', 'INACTIVE'], true),
                'Akun ini belum disetujui atau sudah ditolak',
            );
            $log->info('<=== LOLOS LANGKAH CEK KE-1 (AKUN BOLEH DIATUR: ' . $target->kd_user . ') =====>');

            $baru = [
                PlatformAkses::WEB     => !empty($data['boleh_login_web']) ? 'YA' : 'TIDAK',
                PlatformAkses::ANDROID => !empty($data['boleh_login_android']) ? 'YA' : 'TIDAK',
            ];

            $this->pastikan(
                in_array('YA', $baru, true),
                'Minimal satu platform harus diizinkan. Untuk menutup akun, gunakan Nonaktifkan',
            );
            $log->info('<=== LOLOS LANGKAH CEK KE-2 (MINIMAL SATU PLATFORM DIIZINKAN) =====>');

            $ubah    = [];
            $dicabut = [];

            foreach ($baru as $platform => $nilai) {
                $kolom = PlatformAkses::kolomLogin($platform);

                if (($target->{$kolom} ?? 'YA') !== $nilai) {
                    $ubah[$kolom] = $nilai;

                    if ($nilai === 'TIDAK') {
                        $dicabut[] = $platform;
                    }
                }
            }

            if (!$ubah) {
                return ['message' => 'Tidak ada perubahan'];
            }

            $log->info('<=== MULAI PROSES INSERT ATAU UPDATE (tbl_user) =====>');
            $target->forceFill($ubah)->save();
            $log->info('<=== SELESAI INSERT ATAU UPDATE (tbl_user) =====>');

            foreach ($dicabut as $platform) {
                $target->tokens()->whereIn('name', PlatformAkses::namaToken($platform))->delete();
                $log->info('<=== SESI ' . strtoupper($platform) . ' DIAKHIRI (' . $target->kd_user . ') =====>');
            }

            return ['message' => 'Akses platform berhasil diperbarui'];
        });

        if (!$hasil['status']) {
            $log->error('<=== PROSES DI AksesPlatformService GAGAL: ' . ($hasil['message'] ?? '') . ' =====>');

            return $hasil;
        }

        $log->info('<=== PROSES SIMPAN ATAU UPDATE SELESAI (' . $kdUser . ' | OLEH ' . $actor->user_name . ') =====>');

        return $hasil;
    }
}
