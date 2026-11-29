<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterDepartemen;
use App\Models\MasterDivisi;
use App\Models\MasterJenisRiwayatDepartemen;
use App\Models\MasterPerusahaan;
use App\Models\RiwayatDepartemen;
use App\Service\Concerns\GeneratesAuditData;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DepartemenService
{
    use GeneratesAuditData;

    private function generateKdDepartemen(): string
    {
        $kdDepartemen = $this->nextCode(MasterDepartemen::class, 'kd_departemen', 'DEP');

        return $kdDepartemen;
    }

    private function generateKdRiwayatDepartemen(): string
    {
        $kdRiwayat = $this->nextCode(RiwayatDepartemen::class, 'kd_riwayat_departemen', 'RWDEP');

        return $kdRiwayat;
    }

    private function getDescendantIds(string $kdDepartemen): array
    {
        $ids   = [];
        $queue = [$kdDepartemen];

        while (!empty($queue)) {
            $children = MasterDepartemen::whereIn('kd_induk', $queue)->pluck('kd_departemen')->all();
            $children = array_values(array_diff($children, $ids));
            $ids      = array_merge($ids, $children);
            $queue    = $children;
        }

        return $ids;
    }

    private function sanitizeData(array $data): array
    {
        $daftarKolomTeks = ['kode', 'nama_departemen', 'keterangan', 'alasan'];

        foreach ($daftarKolomTeks as $kolom) {
            if (isset($data[$kolom])) {
                $nilai = trim(strip_tags((string) $data[$kolom]));
                $data[$kolom] = $nilai === '' ? null : $nilai;
            }
        }

        if (isset($data['kode'])) {
            $data['kode'] = strtoupper($data['kode']);
        }

        return $data;
    }

    private function buildSnapshotDepartemen(array $dataDepartemen): array
    {
        $snapshot = Arr::only($dataDepartemen, ['kode', 'nama_departemen', 'keterangan', 'kd_perusahaan', 'kd_divisi', 'kd_induk']);

        return $snapshot;
    }

    private function buildSelisihData(array $dataLama, array $dataBaru, array $daftarKolom): ?array
    {
        $nilaiLama = [];
        $nilaiBaru = [];

        foreach ($daftarKolom as $kolom) {
            $lama = $dataLama[$kolom] ?? null;
            $baru = $dataBaru[$kolom] ?? null;

            if ($lama !== $baru) {
                $nilaiLama[$kolom] = $lama;
                $nilaiBaru[$kolom] = $baru;
            }
        }

        $selisih = $nilaiLama ? [$nilaiLama, $nilaiBaru] : null;

        return $selisih;
    }

    // Nama departemen tidak boleh kembar di lingkup yang sama: perusahaan, divisi, dan induk yang sama
    private function isNamaSudahDipakai(string $kdPerusahaan, ?string $kdDivisi, ?string $kdInduk, string $namaDepartemen, ?string $kecualiKdDepartemen = null): bool
    {
        $queryNama = MasterDepartemen::where('kd_perusahaan', $kdPerusahaan)
            ->whereRaw('LOWER(nama_departemen) = ?', [mb_strtolower($namaDepartemen)]);

        if ($kdDivisi) {
            $queryNama->where('kd_divisi', $kdDivisi);
        } else {
            $queryNama->whereNull('kd_divisi');
        }

        if ($kdInduk) {
            $queryNama->where('kd_induk', $kdInduk);
        } else {
            $queryNama->whereNull('kd_induk');
        }

        if ($kecualiKdDepartemen) {
            $queryNama->where('kd_departemen', '!=', $kecualiKdDepartemen);
        }

        $sudahDipakai = $queryNama->exists();

        return $sudahDipakai;
    }

    // Contoh hasil: "Produksi, Gudang, QC, dan 2 lainnya"
    private function ringkasNamaDepartemen(Collection $daftarNama): string
    {
        $namaTampil = $daftarNama->take(5)->implode(', ');
        $sisa       = $daftarNama->count() - 5;

        $ringkasan = $sisa > 0 ? $namaTampil . ', dan ' . $sisa . ' lainnya' : $namaTampil;

        return $ringkasan;
    }

    private function createRiwayatDepartemen(string $kdDepartemen, string $kodeJenis, ?array $nilaiLama, ?array $nilaiBaru, string $tglBerlaku, ?string $alasan, string $userName): void
    {
        $jenisRiwayat = MasterJenisRiwayatDepartemen::whereRaw('LOWER(kode) = ?', [strtolower($kodeJenis)])
            ->where('status', 'AKTIF')
            ->first();

        if (!$jenisRiwayat) {
            throw new \RuntimeException("Jenis riwayat \"$kodeJenis\" belum tersedia. Jalankan seeder JenisRiwayatDepartemenSeeder");
        }

        RiwayatDepartemen::create([
            'kd_riwayat_departemen' => $this->generateKdRiwayatDepartemen(),
            'kd_departemen'         => $kdDepartemen,
            'kd_jenis_riwayat'      => $jenisRiwayat->kd_jenis_riwayat,
            'nama_lama'             => $nilaiLama,
            'nama_baru'             => $nilaiBaru,
            'tgl_berlaku'           => $tglBerlaku,
            'alasan'                => $alasan,
        ] + $this->auditFieldsBaru($userName) + $this->deviceFields());
    }

    public function getAllDepartemen(?string $kdPerusahaan = null)
    {
        $queryDepartemen = MasterDepartemen::with([
            'perusahaan:kd_perusahaan,kode_cabang,nama',
            'divisi:kd_divisi,kode,nama_divisi',
        ])->orderBy('nama_departemen', 'ASC');

        if ($kdPerusahaan) {
            $queryDepartemen->where('kd_perusahaan', $kdPerusahaan);
        }

        $semuaDepartemen    = $queryDepartemen->get();
        $jumlahSubDepartemen = $semuaDepartemen->whereNotNull('kd_induk')->groupBy('kd_induk')->map->count();

        $daftarDepartemen = $semuaDepartemen->map(fn($departemen) => $departemen->only([
            'kd_departemen',
            'kd_perusahaan',
            'kd_divisi',
            'kd_induk',
            'kode',
            'nama_departemen',
            'keterangan',
            'status',
        ]) + [
            'kode_cabang'     => $departemen->perusahaan?->kode_cabang,
            'nama_perusahaan' => $departemen->perusahaan?->nama,
            'kode_divisi'     => $departemen->divisi?->kode,
            'nama_divisi'     => $departemen->divisi?->nama_divisi,
            'jumlah_anak'     => $jumlahSubDepartemen[$departemen->kd_departemen] ?? 0,
        ])->values();

        return $daftarDepartemen;
    }

    public function getOpsiPerusahaan()
    {
        $daftarPerusahaan = MasterPerusahaan::where('status', 'AKTIF')
            ->orderBy('nama', 'ASC')
            ->get(['kd_perusahaan', 'kode_cabang', 'nama']);

        return $daftarPerusahaan;
    }

    public function getOpsiDivisi(?string $kdPerusahaan = null)
    {
        $queryDivisi = MasterDivisi::orderBy('nama_divisi', 'ASC');

        if ($kdPerusahaan) {
            $queryDivisi->where('kd_perusahaan', $kdPerusahaan);
        }

        $daftarDivisi = $queryDivisi->get(['kd_divisi', 'kd_perusahaan', 'kd_induk', 'kode', 'nama_divisi', 'status']);

        return $daftarDivisi;
    }

    public function getRiwayatDepartemen(string $kdDepartemen): ?array
    {
        $departemenAda = MasterDepartemen::where('kd_departemen', $kdDepartemen)->exists();

        if (!$departemenAda) {
            return null;
        }

        $daftarRiwayat = RiwayatDepartemen::with('jenis:kd_jenis_riwayat,kode,nama')
            ->where('kd_departemen', $kdDepartemen)
            ->orderByDesc('tgl_berlaku')
            ->orderByDesc('kd_riwayat_departemen')
            ->limit(100)
            ->get()
            ->map(fn($riwayat) => [
                'jenis_kode'   => $riwayat->jenis?->kode,
                'jenis_nama'   => $riwayat->jenis?->nama,
                'nama_lama'    => $riwayat->nama_lama,
                'nama_baru'    => $riwayat->nama_baru,
                'tgl_berlaku'  => $riwayat->tgl_berlaku,
                'alasan'       => $riwayat->alasan,
                'dicatat_oleh' => $riwayat->user_input,
                'dicatat_pada' => $riwayat->tgl_input . ' ' . $riwayat->waktu_input,
            ])
            ->all();

        return $daftarRiwayat;
    }

    public function createDepartemen(array $data, string $userName)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-BUAT');

        try {
            $log->info("<=== MULAI PROSES BUAT DEPARTEMEN OLEH " . $userName . " =====>");

            DB::beginTransaction();

            $data = $this->sanitizeData($data);

            $perusahaan = MasterPerusahaan::find($data['kd_perusahaan']);

            if (!$perusahaan || $perusahaan->status !== 'AKTIF') {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Perusahaan tidak ditemukan atau tidak aktif'];
            }

            $kdDivisi = $data['kd_divisi'] ?? null;
            $kdInduk  = $data['kd_induk'] ?? null;

            if ($kdInduk) {
                $indukDepartemen = MasterDepartemen::find($kdInduk);

                if (!$indukDepartemen || $indukDepartemen->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induk departemen tidak ditemukan atau tidak aktif'];
                }

                if ($indukDepartemen->kd_perusahaan !== $perusahaan->kd_perusahaan) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induk departemen harus berada di perusahaan yang sama'];
                }

                if ($kdDivisi && $kdDivisi !== $indukDepartemen->kd_divisi) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Sub-departemen mengikuti divisi induknya. Kosongkan pilihan divisi atau samakan dengan divisi induk'];
                }

                $kdDivisi = $indukDepartemen->kd_divisi;
            }

            $divisi = null;

            if ($kdDivisi) {
                $divisi = MasterDivisi::find($kdDivisi);

                if (!$divisi || $divisi->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Divisi tidak ditemukan atau tidak aktif'];
                }

                if ($divisi->kd_perusahaan !== $perusahaan->kd_perusahaan) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Divisi harus berada di perusahaan yang sama'];
                }
            }

            $kodeSudahDipakai = MasterDepartemen::where('kd_perusahaan', $perusahaan->kd_perusahaan)
                ->whereRaw('LOWER(kode) = ?', [strtolower($data['kode'])])
                ->exists();

            if ($kodeSudahDipakai) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Kode departemen sudah dipakai di perusahaan ini'];
            }

            // Aturan 5: nama tidak kembar di divisi dan induk yang sama
            if ($this->isNamaSudahDipakai($perusahaan->kd_perusahaan, $kdDivisi, $kdInduk, $data['nama_departemen'])) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Nama departemen sudah ada di divisi dan induk yang sama'];
            }

            $kdDepartemen = $this->generateKdDepartemen();

            $dataDepartemen = [
                'kd_departemen'   => $kdDepartemen,
                'kd_perusahaan'   => $perusahaan->kd_perusahaan,
                'kd_divisi'       => $kdDivisi,
                'kd_induk'        => $kdInduk,
                'kode'            => $data['kode'],
                'nama_departemen' => $data['nama_departemen'],
                'keterangan'      => $data['keterangan'] ?? null,
                'status'          => 'AKTIF',
            ] + $this->auditFieldsBaru($userName) + $this->deviceFields();

            MasterDepartemen::create($dataDepartemen);

            $this->createRiwayatDepartemen(
                $kdDepartemen,
                'DIBUAT',
                null,
                $this->buildSnapshotDepartemen($dataDepartemen) + [
                    'nama_perusahaan' => $perusahaan->nama,
                    'nama_divisi'     => $divisi?->nama_divisi,
                ],
                now()->toDateString(),
                null,
                $userName,
            );

            DB::commit();

            $log->info("=== BERHASIL BUAT DEPARTEMEN " . $kdDepartemen . " ===");

            return [
                'status'  => true,
                'message' => 'Departemen berhasil dibuat',
                'data'    => ['kd_departemen' => $kdDepartemen],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('BUAT DEPARTEMEN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat membuat departemen',
            ];
        }
    }

    public function updateDepartemen(string $kdDepartemen, array $data, string $userName)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-UBAH');

        try {
            $log->info("<=== MULAI PROSES UBAH DEPARTEMEN " . $kdDepartemen . " OLEH " . $userName . " =====>");

            DB::beginTransaction();

            $departemen = MasterDepartemen::where('kd_departemen', $kdDepartemen)->lockForUpdate()->first();

            if (!$departemen) {
                DB::rollBack();
                return ['status' => false, 'code' => 404, 'message' => 'Departemen tidak ditemukan'];
            }

            $data = $this->sanitizeData($data);

            // Aturan 1: perusahaan, divisi, dan induk tidak ikut diubah di sini (ada aksi pindah tersendiri)
            // Aturan 2: kode unik per perusahaan
            $kodeSudahDipakai = MasterDepartemen::where('kd_perusahaan', $departemen->kd_perusahaan)
                ->whereRaw('LOWER(kode) = ?', [strtolower($data['kode'])])
                ->where('kd_departemen', '!=', $kdDepartemen)
                ->exists();

            if ($kodeSudahDipakai) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Kode departemen sudah dipakai di perusahaan ini'];
            }

            // Aturan 3: nama tidak kembar di divisi dan induk yang sama
            if ($this->isNamaSudahDipakai($departemen->kd_perusahaan, $departemen->kd_divisi, $departemen->kd_induk, $data['nama_departemen'], $kdDepartemen)) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Nama departemen sudah ada di divisi dan induk yang sama'];
            }

            $dataLama = $departemen->only(['kode', 'nama_departemen', 'keterangan']);
            $dataBaru = [
                'kode'            => $data['kode'],
                'nama_departemen' => $data['nama_departemen'],
                'keterangan'      => $data['keterangan'] ?? null,
            ];

            $perubahanRiwayat = array_filter([
                'UBAH_NAMA'       => $this->buildSelisihData($dataLama, $dataBaru, ['nama_departemen']),
                'UBAH_KODE'       => $this->buildSelisihData($dataLama, $dataBaru, ['kode']),
                'UBAH_KETERANGAN' => $this->buildSelisihData($dataLama, $dataBaru, ['keterangan']),
            ]);

            if (!$perubahanRiwayat) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Tidak ada perubahan yang disimpan'];
            }

            $departemen->update($dataBaru);

            $tglBerlaku = $data['tgl_berlaku'] ?? now()->toDateString();

            foreach ($perubahanRiwayat as $kodeJenis => [$nilaiLama, $nilaiBaru]) {
                $this->createRiwayatDepartemen($kdDepartemen, $kodeJenis, $nilaiLama, $nilaiBaru, $tglBerlaku, $data['alasan'] ?? null, $userName);
            }

            DB::commit();

            $log->info("=== BERHASIL UBAH DEPARTEMEN " . $kdDepartemen . " ===");

            return [
                'status'  => true,
                'message' => 'Data departemen berhasil diperbarui',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('UBAH DEPARTEMEN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat memperbarui departemen',
            ];
        }
    }

    public function updateIndukDepartemen(string $kdDepartemen, array $data, string $userName)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-PINDAH-INDUK');

        try {
            $log->info("<=== MULAI PROSES PINDAH INDUK DEPARTEMEN " . $kdDepartemen . " OLEH " . $userName . " =====>");

            DB::beginTransaction();

            $data = $this->sanitizeData($data);

            $departemen = MasterDepartemen::where('kd_departemen', $kdDepartemen)->lockForUpdate()->first();

            if (!$departemen) {
                DB::rollBack();
                return ['status' => false, 'code' => 404, 'message' => 'Departemen tidak ditemukan'];
            }

            $kdIndukBaru = $data['kd_induk'] ?? null;

            if ($kdIndukBaru === $departemen->kd_induk) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Induk baru sama dengan induk saat ini'];
            }

            $indukBaru = null;

            if ($kdIndukBaru) {
                $indukBaru = MasterDepartemen::find($kdIndukBaru);

                // Aturan 1: induk baru harus aktif
                if (!$indukBaru || $indukBaru->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induk baru tidak ditemukan atau tidak aktif'];
                }

                // Aturan 2: induk baru harus di perusahaan yang sama
                if ($indukBaru->kd_perusahaan !== $departemen->kd_perusahaan) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Departemen hanya dapat dipindahkan di dalam perusahaan yang sama'];
                }

                // Aturan 3: bukan diri sendiri atau turunannya
                if ($kdIndukBaru === $kdDepartemen || in_array($kdIndukBaru, $this->getDescendantIds($kdDepartemen), true)) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Tidak boleh dipindahkan ke bawah dirinya sendiri atau turunannya'];
                }
            }

            // Aturan 4: divisi mengikuti induk baru. Jika menjadi tingkat atas, divisi tetap seperti sekarang
            $kdDivisiLama = $departemen->kd_divisi;
            $kdDivisiBaru = $indukBaru ? $indukBaru->kd_divisi : $kdDivisiLama;

            // Aturan 5: nama tidak kembar di lingkup yang baru
            if ($this->isNamaSudahDipakai($departemen->kd_perusahaan, $kdDivisiBaru, $kdIndukBaru, $departemen->nama_departemen, $kdDepartemen)) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Sudah ada departemen dengan nama yang sama di induk dan divisi tujuan'];
            }

            $indukLama = $departemen->kd_induk ? MasterDepartemen::find($departemen->kd_induk) : null;

            $departemen->update(['kd_induk' => $kdIndukBaru, 'kd_divisi' => $kdDivisiBaru]);

            $namaDivisiLama = $kdDivisiLama ? MasterDivisi::find($kdDivisiLama)?->nama_divisi : null;
            $namaDivisiBaru = $kdDivisiBaru ? MasterDivisi::find($kdDivisiBaru)?->nama_divisi : null;

            $this->createRiwayatDepartemen(
                $kdDepartemen,
                'PINDAH_INDUK',
                ['kd_induk' => $indukLama?->kd_departemen, 'nama_induk' => $indukLama?->nama_departemen, 'kd_divisi' => $kdDivisiLama, 'nama_divisi' => $namaDivisiLama],
                ['kd_induk' => $indukBaru?->kd_departemen, 'nama_induk' => $indukBaru?->nama_departemen, 'kd_divisi' => $kdDivisiBaru, 'nama_divisi' => $namaDivisiBaru],
                $data['tgl_berlaku'],
                $data['alasan'] ?? null,
                $userName,
            );

            if ($kdDivisiBaru !== $kdDivisiLama) {
                $daftarKdTurunan = $this->getDescendantIds($kdDepartemen);

                if ($daftarKdTurunan) {
                    MasterDepartemen::whereIn('kd_departemen', $daftarKdTurunan)->update(['kd_divisi' => $kdDivisiBaru]);

                    foreach ($daftarKdTurunan as $kdTurunan) {
                        $this->createRiwayatDepartemen(
                            $kdTurunan,
                            'PINDAH_DIVISI',
                            ['kd_divisi' => $kdDivisiLama, 'nama_divisi' => $namaDivisiLama],
                            ['kd_divisi' => $kdDivisiBaru, 'nama_divisi' => $namaDivisiBaru],
                            $data['tgl_berlaku'],
                            'Mengikuti pemindahan induk ' . $departemen->nama_departemen,
                            $userName,
                        );
                    }
                }
            }

            DB::commit();

            $log->info("=== BERHASIL PINDAH INDUK DEPARTEMEN " . $kdDepartemen . " ===");

            return [
                'status'  => true,
                'message' => 'Induk departemen berhasil diubah',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('PINDAH INDUK DEPARTEMEN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengubah induk departemen',
            ];
        }
    }

    public function updateDivisiDepartemen(string $kdDepartemen, array $data, string $userName)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-PINDAH-DIVISI');

        try {
            $log->info("<=== MULAI PROSES PINDAH DIVISI DEPARTEMEN " . $kdDepartemen . " OLEH " . $userName . " =====>");

            DB::beginTransaction();

            $data = $this->sanitizeData($data);

            $departemen = MasterDepartemen::where('kd_departemen', $kdDepartemen)->lockForUpdate()->first();

            if (!$departemen) {
                DB::rollBack();
                return ['status' => false, 'code' => 404, 'message' => 'Departemen tidak ditemukan'];
            }

            if ($departemen->kd_induk) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Sub-departemen mengikuti divisi induknya. Pindahkan induknya, atau jadikan departemen tingkat atas terlebih dahulu'];
            }

            $kdDivisiBaru = $data['kd_divisi'] ?? null;

            if ($kdDivisiBaru === $departemen->kd_divisi) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Divisi baru sama dengan divisi saat ini'];
            }

            $divisiBaru = null;

            if ($kdDivisiBaru) {
                $divisiBaru = MasterDivisi::find($kdDivisiBaru);

                if (!$divisiBaru || $divisiBaru->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Divisi baru tidak ditemukan atau tidak aktif'];
                }

                // Aturan 3: divisi baru harus di perusahaan yang sama
                if ($divisiBaru->kd_perusahaan !== $departemen->kd_perusahaan) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Departemen hanya dapat dipindahkan ke divisi di perusahaan yang sama'];
                }
            }

            // Aturan 4: nama tidak kembar di divisi tujuan
            if ($this->isNamaSudahDipakai($departemen->kd_perusahaan, $kdDivisiBaru, null, $departemen->nama_departemen, $kdDepartemen)) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Sudah ada departemen dengan nama yang sama di divisi tujuan'];
            }

            $kdDivisiLama   = $departemen->kd_divisi;
            $namaDivisiLama = $kdDivisiLama ? MasterDivisi::find($kdDivisiLama)?->nama_divisi : null;

            $daftarKdTerdampak = array_merge([$kdDepartemen], $this->getDescendantIds($kdDepartemen));

            MasterDepartemen::whereIn('kd_departemen', $daftarKdTerdampak)->update(['kd_divisi' => $kdDivisiBaru]);

            foreach ($daftarKdTerdampak as $kdTerdampak) {
                $alasanRiwayat = $kdTerdampak === $kdDepartemen
                    ? ($data['alasan'] ?? null)
                    : 'Mengikuti pemindahan divisi ' . $departemen->nama_departemen;

                $this->createRiwayatDepartemen(
                    $kdTerdampak,
                    'PINDAH_DIVISI',
                    ['kd_divisi' => $kdDivisiLama, 'nama_divisi' => $namaDivisiLama],
                    ['kd_divisi' => $divisiBaru?->kd_divisi, 'nama_divisi' => $divisiBaru?->nama_divisi],
                    $data['tgl_berlaku'],
                    $alasanRiwayat,
                    $userName,
                );
            }

            DB::commit();

            $log->info("=== BERHASIL PINDAH DIVISI DEPARTEMEN " . $kdDepartemen . " (" . count($daftarKdTerdampak) . " departemen) ===");

            return [
                'status'  => true,
                'message' => 'Divisi departemen berhasil diubah',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('PINDAH DIVISI DEPARTEMEN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengubah divisi departemen',
            ];
        }
    }

    public function toggleStatusDepartemen(string $kdDepartemen, array $data, string $userName)
    {
        $log = AppLogger::getLogger('DEPARTEMEN-STATUS');

        try {
            $log->info("<=== MULAI PROSES UBAH STATUS DEPARTEMEN " . $kdDepartemen . " OLEH " . $userName . " =====>");

            DB::beginTransaction();

            $data = $this->sanitizeData($data);

            $departemen = MasterDepartemen::where('kd_departemen', $kdDepartemen)->lockForUpdate()->first();

            if (!$departemen) {
                DB::rollBack();
                return ['status' => false, 'code' => 404, 'message' => 'Departemen tidak ditemukan'];
            }

            $tglBerlaku = $data['tgl_berlaku'];
            $alasan     = $data['alasan'] ?? null;

            if ($departemen->status === 'AKTIF') {
                if (!$alasan || mb_strlen($alasan) < 5) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Alasan wajib diisi, minimal 5 karakter'];
                }

                // Aturan 2: sub-departemen aktif harus dinonaktifkan atau dipindah dulu
                $daftarSubAktif = MasterDepartemen::where('kd_induk', $kdDepartemen)
                    ->where('status', 'AKTIF')
                    ->orderBy('nama_departemen', 'ASC')
                    ->pluck('nama_departemen');

                if ($daftarSubAktif->isNotEmpty()) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'code'    => 422,
                        'message' => 'Masih memiliki sub-departemen aktif: ' . $this->ringkasNamaDepartemen($daftarSubAktif) . '. Nonaktifkan atau pindahkan terlebih dahulu',
                    ];
                }

                $departemen->update(['status' => 'TIDAK']);

                $this->createRiwayatDepartemen($kdDepartemen, 'NONAKTIF', ['status' => 'AKTIF'], ['status' => 'TIDAK'], $tglBerlaku, $alasan, $userName);

                DB::commit();

                $log->info("=== BERHASIL NONAKTIFKAN DEPARTEMEN " . $kdDepartemen . " ===");

                return ['status' => true, 'message' => 'Departemen berhasil dinonaktifkan'];
            }

            // Aturan 3: perusahaan pemilik harus aktif
            $perusahaan = MasterPerusahaan::find($departemen->kd_perusahaan);

            if (!$perusahaan || $perusahaan->status !== 'AKTIF') {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Perusahaan pemilik departemen ini masih nonaktif'];
            }

            // Aturan 4: divisi (jika ada) harus aktif
            if ($departemen->kd_divisi) {
                $divisi = MasterDivisi::find($departemen->kd_divisi);

                if (!$divisi || $divisi->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Divisinya masih nonaktif. Aktifkan divisinya terlebih dahulu'];
                }
            }

            // Aturan 5: induk (jika ada) harus aktif
            if ($departemen->kd_induk) {
                $indukDepartemen = MasterDepartemen::find($departemen->kd_induk);

                if (!$indukDepartemen || $indukDepartemen->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induknya masih nonaktif. Aktifkan induknya terlebih dahulu'];
                }
            }

            $departemen->update(['status' => 'AKTIF']);

            $this->createRiwayatDepartemen($kdDepartemen, 'AKTIFKAN', ['status' => 'TIDAK'], ['status' => 'AKTIF'], $tglBerlaku, $alasan, $userName);

            DB::commit();

            $log->info("=== BERHASIL AKTIFKAN DEPARTEMEN " . $kdDepartemen . " ===");

            return ['status' => true, 'message' => 'Departemen berhasil diaktifkan kembali'];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('UBAH STATUS DEPARTEMEN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengubah status departemen',
            ];
        }
    }
}
