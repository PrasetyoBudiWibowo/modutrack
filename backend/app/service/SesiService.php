<?php

namespace App\Service;

use Carbon\Carbon;

class SesiService
{
    public function __construct(private PengaturanKeamananService $pengaturanKeamanan) {}

    public function getStatusSesi($user, $token): array
    {
        $statusSesi = ['valid' => true, 'message' => null, 'tidak_aktif_detik' => 0];

        if (!$token) {
            $statusSesi = ['valid' => false, 'message' => 'Token tidak valid', 'tidak_aktif_detik' => 0];

            return $statusSesi;
        }

        $sekarang      = Carbon::now('Asia/Jakarta');
        $aktivitasAkhir = Carbon::parse($token->last_activity ?? $token->created_at)->timezone('Asia/Jakarta');
        $waktuLogin    = Carbon::parse($token->created_at)->timezone('Asia/Jakarta');

        $kunciBatas = $user->level_user_id == 1 ? 'sesi_menit_super_admin' : 'sesi_menit_user';
        $batasMenit = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan($kunciBatas);
        $batasJam   = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sesi_jam_maks');

        $tidakAktifDetik = $aktivitasAkhir->diffInSeconds($sekarang);
        $umurSesiDetik   = $waktuLogin->diffInSeconds($sekarang);

        if ($tidakAktifDetik >= $batasMenit * 60) {
            $statusSesi = ['valid' => false, 'message' => 'Sesi berakhir karena tidak ada aktivitas', 'tidak_aktif_detik' => $tidakAktifDetik];
        } elseif ($umurSesiDetik >= $batasJam * 3600) {
            $statusSesi = ['valid' => false, 'message' => 'Sesi telah mencapai batas waktu, silakan login kembali', 'tidak_aktif_detik' => $tidakAktifDetik];
        } else {
            $statusSesi['tidak_aktif_detik'] = $tidakAktifDetik;
        }

        return $statusSesi;
    }

    public function updateAktivitasSesi($token): void
    {
        $token->forceFill(['last_activity' => now()])->save();
    }

    public function createTokenSesi($user): string
    {
        $user->tokens()->delete();

        $hasilToken = $user->createToken('auth_token');

        $hasilToken->accessToken->forceFill(['last_activity' => now()])->save();

        $tokenTeks = $hasilToken->plainTextToken;

        return $tokenTeks;
    }
}
