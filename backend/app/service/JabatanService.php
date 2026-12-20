<?php

namespace App\Service;

use App\Models\MasterDepartemen;
use App\Models\MasterDivisi;
use App\Models\MasterJabatan;
use App\Models\MasterJenisRiwayatJabatan;
use App\Models\MasterLevelJabatan;
use App\Models\MasterPerusahaan;
use App\Models\RiwayatJabatan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use App\Service\Concerns\RunsInTransaction;

class JabatanService
{
    use GeneratesAuditData, NormalizesText, RunsInTransaction;

    private const PESAN_UNIK = [
        'master_jabatan_kode_aktif_unique' => 'Kode jabatan sudah dipakai jabatan aktif lain di perusahaan ini',
        'master_jabatan_nama_aktif_unique' => 'Nama jabatan sudah dipakai jabatan aktif lain di perusahaan ini',
    ];

    private function sanitizeData(array $data): array
    {
        $dataBersih = $this->bersihkanTeks($data, ['keterangan', 'alasan'], ['kode', 'nama_jabatan']);

        return $dataBersih;
    }

    private function getDescendantIds(string $kdJabatan): array
    {
        $ids   = [];
        $queue = [$kdJabatan];

        while (!empty($queue)) {
            $children = MasterJabatan::whereIn('kd_induk', $queue)->pluck('kd_jabatan')->all();
            $children = array_values(array_diff($children, $ids));
            $ids      = array_merge($ids, $children);
            $queue    = $children;
        }

        return $ids;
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

    private function createRiwayatJabatan(string $kdJabatan, string $kodeJenis, ?array $nilaiLama, ?array $nilaiBaru, string $tglBerlaku, ?string $alasan, string $userName): void
    {
        $jenisRiwayat = MasterJenisRiwayatJabatan::whereRaw('LOWER(kode) = ?', [strtolower($kodeJenis)])
            ->where('status', 'AKTIF')
            ->first();

        if (!$jenisRiwayat) {
            throw new \RuntimeException("Jenis riwayat \"$kodeJenis\" belum tersedia. Jalankan seeder JenisRiwayatJabatanSeeder");
        }

        RiwayatJabatan::create([
            'kd_riwayat_jabatan' => $this->nextCode(RiwayatJabatan::class, 'kd_riwayat_jabatan', 'RWJB'),
            'kd_jabatan'         => $kdJabatan,
            'kd_jenis_riwayat'   => $jenisRiwayat->kd_jenis_riwayat,
            'nama_lama'          => $nilaiLama,
            'nama_baru'          => $nilaiBaru,
            'tgl_berlaku'        => $tglBerlaku,
            'alasan'             => $alasan,
        ] + $this->auditFieldsBaru($userName) + $this->deviceFields());
    }

    // Kode dan nama tidak boleh sama dengan jabatan AKTIF lain di perusahaan yang sama
    private function pastikanKodeNamaBebas(string $kdPerusahaan, string $kode, string $namaJabatan, ?string $kecualiKdJabatan = null): void
    {
        $queryDasar = fn() => MasterJabatan::where('kd_perusahaan', $kdPerusahaan)
            ->where('status', 'AKTIF')
            ->when($kecualiKdJabatan, fn($q) => $q->where('kd_jabatan', '!=', $kecualiKdJabatan));

        $this->pastikan(
            !$queryDasar()->whereRaw('LOWER(kode) = ?', [mb_strtolower($kode)])->exists(),
            self::PESAN_UNIK['master_jabatan_kode_aktif_unique'],
        );

        $this->pastikan(
            !$queryDasar()->whereRaw('LOWER(nama_jabatan) = ?', [mb_strtolower($namaJabatan)])->exists(),
            self::PESAN_UNIK['master_jabatan_nama_aktif_unique'],
        );
    }

    /**
     * Divisi dan departemen opsional. Departemen yang dipilih menentukan divisinya;
     * divisi tanpa departemen berarti jabatan dibatasi ke divisi saja.
     *
     * @return array{0:?MasterDivisi,1:?MasterDepartemen}
     */
    private function ambilStruktur(?string $kdDivisi, ?string $kdDepartemen, string $kdPerusahaan): array
    {
        $departemen = null;

        if ($kdDepartemen) {
            $departemen = MasterDepartemen::find($kdDepartemen);

            $this->pastikan($departemen && $departemen->status === 'AKTIF', 'Departemen tidak ditemukan atau tidak aktif');
            $this->pastikan($departemen->kd_perusahaan === $kdPerusahaan, 'Departemen harus berada di perusahaan yang sama');

            $this->pastikan(
                !$kdDivisi || !$departemen->kd_divisi || $kdDivisi === $departemen->kd_divisi,
                'Departemen tidak berada di divisi yang dipilih',
            );

            $kdDivisi = $departemen->kd_divisi ?: $kdDivisi;
        }

        $divisi = null;

        if ($kdDivisi) {
            $divisi = MasterDivisi::find($kdDivisi);

            $this->pastikan($divisi && $divisi->status === 'AKTIF', 'Divisi tidak ditemukan atau tidak aktif');
            $this->pastikan($divisi->kd_perusahaan === $kdPerusahaan, 'Divisi harus berada di perusahaan yang sama');
        }

        return [$divisi, $departemen];
    }

    public function getAllJabatan(?string $kdPerusahaan = null): array
    {
        $queryJabatan = MasterJabatan::with([
            'perusahaan:kd_perusahaan,kode_cabang,nama',
            'level:kd_level_jabatan,kode,nama,urutan',
            'induk:kd_jabatan,nama_jabatan',
            'divisi:kd_divisi,nama_divisi',
            'departemen:kd_departemen,kd_divisi,nama_departemen',
        ])->orderBy('nama_jabatan', 'ASC');

        if ($kdPerusahaan) {
            $queryJabatan->where('kd_perusahaan', $kdPerusahaan);
        }

        $semuaJabatan = $queryJabatan->get();

        $jumlahBawahan      = $semuaJabatan->whereNotNull('kd_induk')->groupBy('kd_induk')->map->count();
        $jumlahBawahanAktif = $semuaJabatan->whereNotNull('kd_induk')->where('status', 'AKTIF')->groupBy('kd_induk')->map->count();

        $daftarJabatan = $semuaJabatan->map(fn($jabatan) => $jabatan->only([
            'kd_jabatan',
            'kd_perusahaan',
            'kd_level_jabatan',
            'kd_induk',
            'kd_divisi',
            'kd_departemen',
            'kode',
            'nama_jabatan',
            'keterangan',
            'status',
        ]) + [
            'nama_divisi'          => $jabatan->divisi?->nama_divisi,
            'nama_departemen'      => $jabatan->departemen?->nama_departemen,
            'kode_cabang'          => $jabatan->perusahaan?->kode_cabang,
            'nama_perusahaan'      => $jabatan->perusahaan?->nama,
            'kode_level'           => $jabatan->level?->kode,
            'nama_level'           => $jabatan->level?->nama,
            'urutan_level'         => $jabatan->level?->urutan,
            'nama_induk'           => $jabatan->induk?->nama_jabatan,
            'jumlah_bawahan'       => $jumlahBawahan[$jabatan->kd_jabatan] ?? 0,
            'jumlah_bawahan_aktif' => $jumlahBawahanAktif[$jabatan->kd_jabatan] ?? 0,
        ])->values()->all();

        return $daftarJabatan;
    }

    public function getOpsiPerusahaan()
    {
        $daftarPerusahaan = MasterPerusahaan::where('status', 'AKTIF')
            ->orderBy('nama', 'ASC')
            ->get(['kd_perusahaan', 'kode_cabang', 'nama']);

        return $daftarPerusahaan;
    }

    public function getOpsiLevel()
    {
        $daftarLevel = MasterLevelJabatan::where('status', 'AKTIF')
            ->orderBy('urutan', 'ASC')
            ->orderBy('nama', 'ASC')
            ->get(['kd_level_jabatan', 'kode', 'nama', 'urutan']);

        return $daftarLevel;
    }

    public function getOpsiDepartemen(?string $kdPerusahaan = null): array
    {
        $daftarDivisi = MasterDivisi::where('status', 'AKTIF')
            ->when($kdPerusahaan, fn($q) => $q->where('kd_perusahaan', $kdPerusahaan))
            ->orderBy('nama_divisi', 'ASC')
            ->get(['kd_divisi', 'kd_perusahaan', 'nama_divisi'])
            ->map(fn($d) => [
                'kd_divisi'     => $d->kd_divisi,
                'kd_perusahaan' => $d->kd_perusahaan,
                'nama_divisi'   => $d->nama_divisi,
            ])
            ->values()
            ->all();

        $daftarDepartemen = MasterDepartemen::with('divisi:kd_divisi,nama_divisi')
            ->where('status', 'AKTIF')
            ->when($kdPerusahaan, fn($q) => $q->where('kd_perusahaan', $kdPerusahaan))
            ->orderBy('nama_departemen', 'ASC')
            ->get(['kd_departemen', 'kd_perusahaan', 'kd_divisi', 'nama_departemen'])
            ->map(fn($d) => [
                'kd_departemen'   => $d->kd_departemen,
                'kd_perusahaan'   => $d->kd_perusahaan,
                'kd_divisi'       => $d->kd_divisi,
                'nama_departemen' => $d->nama_departemen,
                'nama_divisi'     => $d->divisi?->nama_divisi,
            ])
            ->values()
            ->all();

        return ['divisi' => $daftarDivisi, 'departemen' => $daftarDepartemen];
    }

    public function getRiwayatJabatan(string $kdJabatan): ?array
    {
        if (!MasterJabatan::where('kd_jabatan', $kdJabatan)->exists()) {
            return null;
        }

        $daftarRiwayat = RiwayatJabatan::with('jenis:kd_jenis_riwayat,kode,nama')
            ->where('kd_jabatan', $kdJabatan)
            ->orderByDesc('tgl_berlaku')
            ->orderByDesc('kd_riwayat_jabatan')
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

    public function createJabatan(array $data, string $userName): array
    {
        return $this->transaksi('createJabatan', function () use ($data, $userName) {
            $data = $this->sanitizeData($data);

            $perusahaan = MasterPerusahaan::find($data['kd_perusahaan']);
            $this->pastikan($perusahaan && $perusahaan->status === 'AKTIF', 'Perusahaan tidak ditemukan atau tidak aktif');

            $level = MasterLevelJabatan::find($data['kd_level_jabatan']);
            $this->pastikan($level && $level->status === 'AKTIF', 'Level jabatan tidak ditemukan atau tidak aktif');

            $induk = null;

            if (!empty($data['kd_induk'])) {
                $induk = MasterJabatan::find($data['kd_induk']);

                $this->pastikan($induk && $induk->status === 'AKTIF', 'Atasan tidak ditemukan atau tidak aktif');
                $this->pastikan($induk->kd_perusahaan === $perusahaan->kd_perusahaan, 'Atasan harus berada di perusahaan yang sama');
            }

            [$divisi, $departemen] = $this->ambilStruktur($data['kd_divisi'] ?? null, $data['kd_departemen'] ?? null, $perusahaan->kd_perusahaan);

            $this->pastikanKodeNamaBebas($perusahaan->kd_perusahaan, $data['kode'], $data['nama_jabatan']);

            $kdJabatan = $this->nextCode(MasterJabatan::class, 'kd_jabatan', 'JBT');

            $dataJabatan = [
                'kd_jabatan'       => $kdJabatan,
                'kd_perusahaan'    => $perusahaan->kd_perusahaan,
                'kd_level_jabatan' => $level->kd_level_jabatan,
                'kd_induk'         => $induk?->kd_jabatan,
                'kd_divisi'        => $divisi?->kd_divisi,
                'kd_departemen'    => $departemen?->kd_departemen,
                'kode'             => $data['kode'],
                'nama_jabatan'     => $data['nama_jabatan'],
                'keterangan'       => $data['keterangan'] ?? null,
                'status'           => 'AKTIF',
            ] + $this->auditFieldsBaru($userName) + $this->deviceFields();

            MasterJabatan::create($dataJabatan);

            $this->createRiwayatJabatan(
                $kdJabatan,
                'DIBUAT',
                null,
                [
                    'kode'             => $dataJabatan['kode'],
                    'nama_jabatan'     => $dataJabatan['nama_jabatan'],
                    'keterangan'       => $dataJabatan['keterangan'],
                    'kd_perusahaan'    => $dataJabatan['kd_perusahaan'],
                    'nama_perusahaan'  => $perusahaan->nama,
                    'kd_level_jabatan' => $level->kd_level_jabatan,
                    'nama_level'       => $level->nama,
                    'kd_induk'         => $induk?->kd_jabatan,
                    'nama_induk'       => $induk?->nama_jabatan,
                    'kd_divisi'        => $divisi?->kd_divisi,
                    'nama_divisi'      => $divisi?->nama_divisi,
                    'kd_departemen'    => $departemen?->kd_departemen,
                    'nama_departemen'  => $departemen?->nama_departemen,
                ],
                now()->toDateString(),
                null,
                $userName,
            );

            return ['message' => 'Jabatan berhasil dibuat', 'data' => ['kd_jabatan' => $kdJabatan]];
        }, self::PESAN_UNIK);
    }

    public function updateJabatan(string $kdJabatan, array $data, string $userName): array
    {
        return $this->transaksi('updateJabatan', function () use ($kdJabatan, $data, $userName) {
            $jabatan = MasterJabatan::where('kd_jabatan', $kdJabatan)->lockForUpdate()->first();
            $this->pastikan($jabatan, 'Jabatan tidak ditemukan', 404);

            $data = $this->sanitizeData($data);

            $levelBaru = MasterLevelJabatan::find($data['kd_level_jabatan']);
            $this->pastikan($levelBaru, 'Level jabatan tidak ditemukan');

            $levelBerubah = $levelBaru->kd_level_jabatan !== $jabatan->kd_level_jabatan;

            if ($levelBerubah) {
                $this->pastikan($levelBaru->status === 'AKTIF', 'Level jabatan yang dipilih tidak aktif');
            }

            // jabatan nonaktif tidak ikut aturan unik, pengecekannya dilakukan saat diaktifkan kembali
            if ($jabatan->status === 'AKTIF') {
                $this->pastikanKodeNamaBebas($jabatan->kd_perusahaan, $data['kode'], $data['nama_jabatan'], $kdJabatan);
            }

            // Tidak mengirim kd_divisi / kd_departemen berarti bagian itu tidak diubah
            $divisiLama     = $jabatan->divisi;
            $departemenLama = $jabatan->departemen;
            $divisiBaru     = $divisiLama;
            $departemenBaru = $departemenLama;

            if (array_key_exists('kd_divisi', $data) || array_key_exists('kd_departemen', $data)) {
                $kdDivisiBaru = array_key_exists('kd_divisi', $data) ? ($data['kd_divisi'] ?: null) : $jabatan->kd_divisi;
                $kdDeptBaru   = array_key_exists('kd_departemen', $data) ? ($data['kd_departemen'] ?: null) : $jabatan->kd_departemen;

                if ($kdDivisiBaru !== $jabatan->kd_divisi || $kdDeptBaru !== $jabatan->kd_departemen) {
                    [$divisiBaru, $departemenBaru] = $this->ambilStruktur($kdDivisiBaru, $kdDeptBaru, $jabatan->kd_perusahaan);
                }
            }

            $levelLama = $jabatan->level;

            $dataLama = [
                'kode'             => $jabatan->kode,
                'nama_jabatan'     => $jabatan->nama_jabatan,
                'keterangan'       => $jabatan->keterangan,
                'kd_level_jabatan' => $jabatan->kd_level_jabatan,
                'nama_level'       => $levelLama?->nama,
                'kd_divisi'        => $jabatan->kd_divisi,
                'nama_divisi'      => $divisiLama?->nama_divisi,
                'kd_departemen'    => $jabatan->kd_departemen,
                'nama_departemen'  => $departemenLama?->nama_departemen,
            ];

            $dataBaru = [
                'kode'             => $data['kode'],
                'nama_jabatan'     => $data['nama_jabatan'],
                'keterangan'       => $data['keterangan'] ?? null,
                'kd_level_jabatan' => $levelBaru->kd_level_jabatan,
                'nama_level'       => $levelBaru->nama,
                'kd_divisi'        => $divisiBaru?->kd_divisi,
                'nama_divisi'      => $divisiBaru?->nama_divisi,
                'kd_departemen'    => $departemenBaru?->kd_departemen,
                'nama_departemen'  => $departemenBaru?->nama_departemen,
            ];

            $perubahanRiwayat = array_filter([
                'UBAH_NAMA'       => $this->buildSelisihData($dataLama, $dataBaru, ['nama_jabatan']),
                'UBAH_KODE'       => $this->buildSelisihData($dataLama, $dataBaru, ['kode']),
                'UBAH_KETERANGAN' => $this->buildSelisihData($dataLama, $dataBaru, ['keterangan']),
                'UBAH_LEVEL'      => $this->buildSelisihData($dataLama, $dataBaru, ['kd_level_jabatan', 'nama_level']),
                'UBAH_DIVISI'     => $this->buildSelisihData($dataLama, $dataBaru, ['kd_divisi', 'nama_divisi']),
                'UBAH_DEPARTEMEN' => $this->buildSelisihData($dataLama, $dataBaru, ['kd_departemen', 'nama_departemen']),
            ]);

            $this->pastikan($perubahanRiwayat, 'Tidak ada perubahan yang disimpan');

            $jabatan->update([
                'kode'             => $dataBaru['kode'],
                'nama_jabatan'     => $dataBaru['nama_jabatan'],
                'keterangan'       => $dataBaru['keterangan'],
                'kd_level_jabatan' => $dataBaru['kd_level_jabatan'],
                'kd_divisi'        => $dataBaru['kd_divisi'],
                'kd_departemen'    => $dataBaru['kd_departemen'],
            ]);

            $tglBerlaku = $data['tgl_berlaku'] ?? now()->toDateString();

            foreach ($perubahanRiwayat as $kodeJenis => [$nilaiLama, $nilaiBaru]) {
                $this->createRiwayatJabatan($kdJabatan, $kodeJenis, $nilaiLama, $nilaiBaru, $tglBerlaku, $data['alasan'] ?? null, $userName);
            }

            return ['message' => 'Data jabatan berhasil diperbarui'];
        }, self::PESAN_UNIK);
    }

    public function updateIndukJabatan(string $kdJabatan, array $data, string $userName): array
    {
        return $this->transaksi('updateIndukJabatan', function () use ($kdJabatan, $data, $userName) {
            $data = $this->sanitizeData($data);

            $jabatan = MasterJabatan::where('kd_jabatan', $kdJabatan)->lockForUpdate()->first();
            $this->pastikan($jabatan, 'Jabatan tidak ditemukan', 404);

            $kdIndukBaru = $data['kd_induk'] ?? null;

            $this->pastikan($kdIndukBaru !== $jabatan->kd_induk, 'Atasan baru sama dengan atasan saat ini');

            $indukBaru = null;

            if ($kdIndukBaru) {
                $indukBaru = MasterJabatan::find($kdIndukBaru);

                $this->pastikan($indukBaru && $indukBaru->status === 'AKTIF', 'Atasan baru tidak ditemukan atau tidak aktif');
                $this->pastikan($indukBaru->kd_perusahaan === $jabatan->kd_perusahaan, 'Jabatan hanya dapat dipindahkan di dalam perusahaan yang sama');
                $this->pastikan(
                    $kdIndukBaru !== $kdJabatan && !in_array($kdIndukBaru, $this->getDescendantIds($kdJabatan), true),
                    'Tidak boleh dipindahkan ke bawah dirinya sendiri atau bawahannya',
                );
            }

            $indukLama = $jabatan->kd_induk ? MasterJabatan::find($jabatan->kd_induk) : null;

            $jabatan->update(['kd_induk' => $kdIndukBaru]);

            $this->createRiwayatJabatan(
                $kdJabatan,
                'PINDAH_INDUK',
                ['kd_induk' => $indukLama?->kd_jabatan, 'nama_induk' => $indukLama?->nama_jabatan],
                ['kd_induk' => $indukBaru?->kd_jabatan, 'nama_induk' => $indukBaru?->nama_jabatan],
                $data['tgl_berlaku'],
                $data['alasan'] ?? null,
                $userName,
            );

            return ['message' => 'Atasan jabatan berhasil diubah'];
        });
    }

    public function toggleStatusJabatan(string $kdJabatan, array $data, string $userName): array
    {
        return $this->transaksi('toggleStatusJabatan', function () use ($kdJabatan, $data, $userName) {
            $data = $this->sanitizeData($data);

            $jabatan = MasterJabatan::where('kd_jabatan', $kdJabatan)->lockForUpdate()->first();
            $this->pastikan($jabatan, 'Jabatan tidak ditemukan', 404);

            $tglBerlaku = $data['tgl_berlaku'];
            $alasan     = $data['alasan'] ?? null;

            if ($jabatan->status === 'AKTIF') {
                $this->pastikan($alasan && mb_strlen($alasan) >= 5, 'Alasan wajib diisi, minimal 5 karakter');

                $daftarBawahanAktif = MasterJabatan::where('kd_induk', $kdJabatan)
                    ->where('status', 'AKTIF')
                    ->orderBy('nama_jabatan', 'ASC')
                    ->pluck('nama_jabatan');

                if ($daftarBawahanAktif->isNotEmpty()) {
                    $namaTampil = $daftarBawahanAktif->take(5)->implode(', ');
                    $sisa       = $daftarBawahanAktif->count() - 5;
                    $ringkasan  = $sisa > 0 ? $namaTampil . ', dan ' . $sisa . ' lainnya' : $namaTampil;

                    $this->gagal('Masih memiliki bawahan aktif: ' . $ringkasan . '. Nonaktifkan atau pindahkan bawahan tersebut terlebih dahulu');
                }

                $jabatan->update(['status' => 'TIDAK']);

                $this->createRiwayatJabatan($kdJabatan, 'NONAKTIF', ['status' => 'AKTIF'], ['status' => 'TIDAK'], $tglBerlaku, $alasan, $userName);

                return ['message' => 'Jabatan berhasil dinonaktifkan'];
            }

            $perusahaan = MasterPerusahaan::find($jabatan->kd_perusahaan);
            $this->pastikan($perusahaan && $perusahaan->status === 'AKTIF', 'Perusahaan pemilik jabatan ini masih nonaktif');

            $level = MasterLevelJabatan::find($jabatan->kd_level_jabatan);
            $this->pastikan($level && $level->status === 'AKTIF', 'Level jabatan ini masih nonaktif. Aktifkan levelnya atau ganti levelnya terlebih dahulu');

            if ($jabatan->kd_divisi) {
                $divisi = MasterDivisi::find($jabatan->kd_divisi);

                $this->pastikan($divisi && $divisi->status === 'AKTIF', 'Divisi jabatan ini masih nonaktif. Aktifkan divisinya atau ganti divisi jabatannya terlebih dahulu');
            }

            if ($jabatan->kd_departemen) {
                $departemen = MasterDepartemen::find($jabatan->kd_departemen);

                $this->pastikan($departemen && $departemen->status === 'AKTIF', 'Departemen jabatan ini masih nonaktif. Aktifkan departemennya atau ganti departemen jabatannya terlebih dahulu');
            }

            if ($jabatan->kd_induk) {
                $induk = MasterJabatan::find($jabatan->kd_induk);

                $this->pastikan($induk && $induk->status === 'AKTIF', 'Atasannya masih nonaktif. Aktifkan atasannya terlebih dahulu atau pindahkan ke atasan lain');
            }

            $this->pastikanKodeNamaBebas($jabatan->kd_perusahaan, $jabatan->kode, $jabatan->nama_jabatan, $kdJabatan);

            $jabatan->update(['status' => 'AKTIF']);

            $this->createRiwayatJabatan($kdJabatan, 'AKTIFKAN', ['status' => 'TIDAK'], ['status' => 'AKTIF'], $tglBerlaku, $alasan, $userName);

            return ['message' => 'Jabatan berhasil diaktifkan kembali'];
        }, self::PESAN_UNIK);
    }
}
