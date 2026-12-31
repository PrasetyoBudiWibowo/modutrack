<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\PengaturanKeamanan;
use App\Models\RiwayatPengaturanKeamanan;
use App\Models\tbl_user;
use App\Service\Concerns\GeneratesAuditData;
use Illuminate\Support\Facades\DB;

class KelolaPengaturanKeamananService
{
    use GeneratesAuditData;

    private const URUTAN_KUNCI = [
        'login_maks_gagal',
        'login_menit_kunci',
        'login_ip_beda_kunci_akun',
        'login_kunci_ke_suspend',
        'login_menit_suspend',
        'sesi_menit_user',
        'sesi_menit_super_admin',
        'sesi_jam_maks',
        'sandi_wajib_ganti_pertama',
        'sandi_kadaluarsa_hari',
        'sandi_riwayat_jumlah',
        'sandi_riwayat_simpan',
        'sesi_menit_user_android',
        'sesi_menit_super_admin_android',
        'sesi_jam_maks_android'
    ];

    private const KUNCI_RIWAYAT_PASSWORD = [
        'sandi_riwayat_jumlah',
        'sandi_riwayat_simpan',
    ];

    private const MODE_HITUNG_ULANG = ['DARI_HARI_INI', 'DARI_TGL_GANTI'];

    public function __construct(
        private PengaturanKeamananService $pengaturanKeamanan,
        private KebijakanPasswordService $kebijakanPassword,
    ) {}

    private function cekNilaiPengaturan(PengaturanKeamanan $pengaturan, string $nilai): ?string
    {
        $pesanError = null;

        if ($pengaturan->tipe === 'YA_TIDAK') {
            if (!in_array($nilai, ['YA', 'TIDAK'], true)) {
                $pesanError = $pengaturan->judul . ' harus YA atau TIDAK';
            }

            return $pesanError;
        }

        if ($nilai === '' || !ctype_digit($nilai) || strlen($nilai) > 9) {
            $pesanError = $pengaturan->judul . ' harus berupa angka bulat';

            return $pesanError;
        }

        $angka = (int) $nilai;

        if ($pengaturan->nilai_min !== null && $angka < (int) $pengaturan->nilai_min) {
            $pesanError = $pengaturan->judul . ' minimal ' . $pengaturan->nilai_min;
        } elseif ($pengaturan->nilai_maks !== null && $angka > (int) $pengaturan->nilai_maks) {
            $pesanError = $pengaturan->judul . ' maksimal ' . $pengaturan->nilai_maks;
        }

        return $pesanError;
    }

    private function getUrutanKunci(string $kunci): int
    {
        $urutan = array_search($kunci, self::URUTAN_KUNCI, true);

        return $urutan === false ? 999 : $urutan;
    }

    public function getDaftarPengaturanKeamanan(): array
    {
        $daftar = PengaturanKeamanan::all()
            ->sortBy(fn($pengaturan) => $this->getUrutanKunci($pengaturan->kunci))
            ->values()
            ->map(fn($pengaturan) => [
                'kunci'      => $pengaturan->kunci,
                'nilai'      => (string) $pengaturan->nilai,
                'tipe'       => $pengaturan->tipe,
                'nilai_min'  => $pengaturan->nilai_min,
                'nilai_maks' => $pengaturan->nilai_maks,
                'kelompok'   => $pengaturan->kelompok,
                'judul'      => $pengaturan->judul,
                'keterangan' => $pengaturan->keterangan,
            ])
            ->all();

        return ['status' => true, 'message' => 'Data pengaturan keamanan', 'data' => $daftar];
    }

    public function updatePengaturanKeamanan(array $usulan, $actor): array
    {
        $log = AppLogger::getLogger('UBAH-PENGATURAN-KEAMANAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES UBAH PENGATURAN KEAMANAN =====>");

            $baris = PengaturanKeamanan::whereIn('kunci', array_keys($usulan))
                ->lockForUpdate()
                ->get()
                ->keyBy('kunci');

            $perubahan = [];

            foreach ($usulan as $kunci => $nilaiUsulan) {
                $pengaturan = $baris->get($kunci);

                if (!$pengaturan) {
                    DB::rollBack();

                    return ['status' => false, 'code' => 422, 'message' => 'Pengaturan tidak dikenal: ' . $kunci];
                }

                $nilaiBaru  = trim((string) $nilaiUsulan);
                $pesanError = $this->cekNilaiPengaturan($pengaturan, $nilaiBaru);

                if ($pesanError) {
                    DB::rollBack();

                    return ['status' => false, 'code' => 422, 'message' => $pesanError];
                }

                if ($pengaturan->tipe === 'ANGKA') {
                    $nilaiBaru = (string) ((int) $nilaiBaru);
                }

                if ($nilaiBaru !== (string) $pengaturan->nilai) {
                    $perubahan[$kunci] = ['lama' => (string) $pengaturan->nilai, 'baru' => $nilaiBaru];
                }
            }

            if (empty($perubahan)) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => 'Tidak ada perubahan yang disimpan',
                    'data'    => ['jumlah_berubah' => 0, 'riwayat_password_dihapus' => 0],
                ];
            }

            $nilaiSetelahUbah = PengaturanKeamanan::pluck('nilai', 'kunci')->all();

            foreach ($perubahan as $kunci => $nilai) {
                $nilaiSetelahUbah[$kunci] = $nilai['baru'];
            }

            $jumlahCek    = (int) ($nilaiSetelahUbah['sandi_riwayat_jumlah'] ?? 0);
            $jumlahSimpan = (int) ($nilaiSetelahUbah['sandi_riwayat_simpan'] ?? 0);

            if ($jumlahSimpan < $jumlahCek) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Jumlah riwayat password yang disimpan tidak boleh lebih kecil dari jumlah password yang tidak boleh dipakai ulang',
                ];
            }

            foreach ($perubahan as $kunci => $nilai) {
                PengaturanKeamanan::where('kunci', $kunci)->update(['nilai' => $nilai['baru']]);

                RiwayatPengaturanKeamanan::create([
                    'kunci'      => $kunci,
                    'nilai_lama' => $nilai['lama'],
                    'nilai_baru' => $nilai['baru'],
                ] + $this->auditFieldsBaru($actor->user_name) + $this->deviceFields());
            }

            $this->pengaturanKeamanan->hapusCachePengaturanKeamanan();

            $riwayatPasswordDihapus = 0;

            if (array_intersect(array_keys($perubahan), self::KUNCI_RIWAYAT_PASSWORD)) {
                $riwayatPasswordDihapus = $this->kebijakanPassword->hapusRiwayatPasswordKelebihanSemuaUser();
            }

            DB::commit();

            $this->pengaturanKeamanan->hapusCachePengaturanKeamanan();

            $log->info("=== BERHASIL UBAH PENGATURAN KEAMANAN === " . implode(', ', array_keys($perubahan)) . ' | OLEH ' . $actor->user_name);

            return [
                'status'  => true,
                'message' => 'Pengaturan keamanan berhasil disimpan (' . count($perubahan) . ' perubahan)',
                'data'    => [
                    'jumlah_berubah'           => count($perubahan),
                    'riwayat_password_dihapus' => $riwayatPasswordDihapus,
                ],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('UBAH PENGATURAN KEAMANAN GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat menyimpan pengaturan'];
        }
    }

    public function getRiwayatPengaturanKeamanan(?string $kunci): array
    {
        $query = RiwayatPengaturanKeamanan::query()
            ->join('master_pengaturan_keamanan as pengaturan', 'pengaturan.kunci', '=', 'riwayat_pengaturan_keamanan.kunci')
            ->select(
                'riwayat_pengaturan_keamanan.id_riwayat',
                'riwayat_pengaturan_keamanan.kunci',
                'riwayat_pengaturan_keamanan.nilai_lama',
                'riwayat_pengaturan_keamanan.nilai_baru',
                'riwayat_pengaturan_keamanan.tgl_input',
                'riwayat_pengaturan_keamanan.waktu_input',
                'riwayat_pengaturan_keamanan.user_input',
                'riwayat_pengaturan_keamanan.alamat_device',
                'riwayat_pengaturan_keamanan.device',
                'pengaturan.judul',
                'pengaturan.tipe',
            )
            ->orderByDesc('riwayat_pengaturan_keamanan.id_riwayat')
            ->limit(200);

        if ($kunci) {
            $query->where('riwayat_pengaturan_keamanan.kunci', $kunci);
        }

        $riwayat = $query->get()->all();

        return ['status' => true, 'message' => 'Riwayat pengaturan keamanan', 'data' => $riwayat];
    }

    private function getRumusTglKadaluarsa(string $mode): string
    {
        $rumus = $mode === 'DARI_TGL_GANTI'
            ? 'COALESCE(tgl_ganti_password, CAST(? AS date)) + CAST(? AS integer)'
            : 'CAST(? AS date) + CAST(? AS integer)';

        return $rumus;
    }

    public function getPratinjauHitungUlangKadaluarsa(string $mode): array
    {
        if (!in_array($mode, self::MODE_HITUNG_ULANG, true)) {
            return ['status' => false, 'code' => 422, 'message' => 'Mode hitung ulang tidak valid'];
        }

        $batasHari = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_kadaluarsa_hari');

        if ($batasHari <= 0) {
            return ['status' => false, 'code' => 422, 'message' => 'Masa berlaku password sedang dimatikan (0 hari). Isi dulu masa berlaku password lalu simpan.'];
        }

        $hariIni    = now('Asia/Jakarta')->toDateString();
        $jumlahUser = tbl_user::where('wajib_ganti_password', 'TIDAK')->count();

        $hitung = DB::selectOne(
            "SELECT COUNT(*) AS jumlah FROM tbl_user WHERE wajib_ganti_password = 'TIDAK' AND "
                . $this->getRumusTglKadaluarsa($mode) . ' < CAST(? AS date)',
            [$hariIni, $batasHari, $hariIni]
        );

        return [
            'status'  => true,
            'message' => 'Pratinjau hitung ulang kadaluarsa',
            'data'    => [
                'mode'                       => $mode,
                'batas_hari'                 => $batasHari,
                'jumlah_user'                => $jumlahUser,
                'jumlah_langsung_kadaluarsa' => (int) $hitung->jumlah,
            ],
        ];
    }

    public function updateHitungUlangKadaluarsa(string $mode, $actor): array
    {
        $log = AppLogger::getLogger('HITUNG-ULANG-KADALUARSA-PASSWORD');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES HITUNG ULANG KADALUARSA PASSWORD =====>");

            if (!in_array($mode, self::MODE_HITUNG_ULANG, true)) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Mode hitung ulang tidak valid'];
            }

            $batasHari = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_kadaluarsa_hari');

            if ($batasHari <= 0) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Masa berlaku password sedang dimatikan (0 hari)'];
            }

            $hariIni = now('Asia/Jakarta')->toDateString();

            $jumlahDiubah = DB::update(
                "UPDATE tbl_user SET tgl_kadaluarsa_password = " . $this->getRumusTglKadaluarsa($mode)
                    . " WHERE wajib_ganti_password = 'TIDAK'",
                [$hariIni, $batasHari]
            );

            DB::commit();

            $log->info("=== BERHASIL HITUNG ULANG KADALUARSA PASSWORD === " . $mode . ' | ' . $jumlahDiubah . ' USER | OLEH ' . $actor->user_name);

            return [
                'status'  => true,
                'message' => 'Tanggal kadaluarsa password dihitung ulang untuk ' . $jumlahDiubah . ' user',
                'data'    => ['jumlah_user' => $jumlahDiubah],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('HITUNG ULANG KADALUARSA PASSWORD GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat menghitung ulang kadaluarsa password'];
        }
    }
}
