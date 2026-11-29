<?php

namespace App\Service;

use App\Models\MasterDepartemen;
use App\Models\MasterDivisi;
use App\Models\MasterJenisRiwayatDivisi;
use App\Models\MasterPerusahaan;
use App\Models\RiwayatDivisi;
use App\Service\Concerns\GeneratesAuditData;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DivisiService
{
    use GeneratesAuditData;

    private function generateKdDivisi()
    {
        $currentMonth = Carbon::now()->format('Ym');
        $prefix = 'DIV-' . $currentMonth . '-';

        $last = MasterDivisi::where('kd_divisi', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_divisi', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0000';
        }

        $lastNumber = substr($last->kd_divisi, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    private function generateKdRiwayatDivisi()
    {
        $currentMonth = Carbon::now()->format('Ym');
        $prefix = 'RWD-' . $currentMonth . '-';

        $last = RiwayatDivisi::where('kd_riwayat_divisi', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_riwayat_divisi', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0000';
        }

        $lastNumber = substr($last->kd_riwayat_divisi, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    private function getDescendantIds(string $kdDivisi): array
    {
        $ids   = [];
        $queue = [$kdDivisi];

        while (!empty($queue)) {
            $children = MasterDivisi::whereIn('kd_induk', $queue)->pluck('kd_divisi')->all();
            $children = array_values(array_diff($children, $ids));
            $ids      = array_merge($ids, $children);
            $queue    = $children;
        }

        return $ids;
    }

    private function sanitizeData(array $data): array
    {
        $daftarKolomTeks = ['kode', 'nama_divisi', 'keterangan', 'alasan'];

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

    private function buildSnapshotDivisi(array $dataDivisi): array
    {
        $snapshot = Arr::only($dataDivisi, ['kode', 'nama_divisi', 'keterangan', 'kd_perusahaan', 'kd_induk']);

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

    private function createRiwayatDivisi(string $kdDivisi, string $kodeJenis, ?array $nilaiLama, ?array $nilaiBaru, string $tglBerlaku, ?string $alasan, string $userName): void
    {
        $jenisRiwayat = MasterJenisRiwayatDivisi::whereRaw('LOWER(kode) = ?', [strtolower($kodeJenis)])
            ->where('status', 'AKTIF')
            ->first();

        if (!$jenisRiwayat) {
            throw new \RuntimeException("Jenis riwayat \"$kodeJenis\" belum tersedia. Jalankan seeder JenisRiwayatDivisiSeeder");
        }

        RiwayatDivisi::create([
            'kd_riwayat_divisi' => $this->generateKdRiwayatDivisi(),
            'kd_divisi'         => $kdDivisi,
            'kd_jenis_riwayat'  => $jenisRiwayat->kd_jenis_riwayat,
            'nama_lama'         => $nilaiLama,
            'nama_baru'         => $nilaiBaru,
            'tgl_berlaku'       => $tglBerlaku,
            'alasan'            => $alasan,
        ] + $this->auditFieldsBaru($userName) + $this->deviceFields());
    }

    public function getAllDivisi(?string $kdPerusahaan = null)
    {
        $queryDivisi = MasterDivisi::with('perusahaan:kd_perusahaan,kode_cabang,nama')
            ->orderBy('nama_divisi', 'ASC');

        if ($kdPerusahaan) {
            $queryDivisi->where('kd_perusahaan', $kdPerusahaan);
        }

        $semuaDivisi     = $queryDivisi->get();
        $jumlahSubDivisi = $semuaDivisi->whereNotNull('kd_induk')->groupBy('kd_induk')->map->count();

        $daftarDivisi = $semuaDivisi->map(fn($divisi) => $divisi->only([
            'kd_divisi',
            'kd_perusahaan',
            'kd_induk',
            'kode',
            'nama_divisi',
            'keterangan',
            'status',
        ]) + [
            'kode_cabang'     => $divisi->perusahaan?->kode_cabang,
            'nama_perusahaan' => $divisi->perusahaan?->nama,
            'jumlah_anak'     => $jumlahSubDivisi[$divisi->kd_divisi] ?? 0,
        ])->values();

        return $daftarDivisi;
    }

    public function getOpsiPerusahaan()
    {
        $daftarPerusahaan = MasterPerusahaan::where('status', 'AKTIF')
            ->orderBy('nama', 'ASC')
            ->get(['kd_perusahaan', 'kode_cabang', 'nama']);

        return $daftarPerusahaan;
    }

    public function getRiwayatDivisi(string $kdDivisi): ?array
    {
        $divisiAda = MasterDivisi::where('kd_divisi', $kdDivisi)->exists();

        if (!$divisiAda) {
            return null;
        }

        $daftarRiwayat = RiwayatDivisi::with('jenis:kd_jenis_riwayat,kode,nama')
            ->where('kd_divisi', $kdDivisi)
            ->orderByDesc('tgl_berlaku')
            ->orderByDesc('kd_riwayat_divisi')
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

    public function createDivisi(array $data, string $userName)
    {
        try {
            DB::beginTransaction();

            $data = $this->sanitizeData($data);

            $perusahaan = MasterPerusahaan::find($data['kd_perusahaan']);

            if (!$perusahaan || $perusahaan->status !== 'AKTIF') {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Perusahaan tidak ditemukan atau tidak aktif'];
            }

            $kdIndukDivisi = $data['kd_induk'] ?? null;

            if ($kdIndukDivisi) {
                $indukDivisi = MasterDivisi::find($kdIndukDivisi);

                if (!$indukDivisi || $indukDivisi->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induk divisi tidak ditemukan atau tidak aktif'];
                }

                if ($indukDivisi->kd_perusahaan !== $perusahaan->kd_perusahaan) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induk divisi harus berada di perusahaan yang sama'];
                }
            }

            $kodeSudahDipakai = MasterDivisi::where('kd_perusahaan', $perusahaan->kd_perusahaan)
                ->whereRaw('LOWER(kode) = ?', [strtolower($data['kode'])])
                ->exists();

            if ($kodeSudahDipakai) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Kode divisi sudah dipakai di perusahaan ini'];
            }

            $kdDivisi = $this->generateKdDivisi();

            $dataDivisi = [
                'kd_divisi'     => $kdDivisi,
                'kd_perusahaan' => $perusahaan->kd_perusahaan,
                'kd_induk'      => $kdIndukDivisi,
                'kode'          => $data['kode'],
                'nama_divisi'   => $data['nama_divisi'],
                'keterangan'    => $data['keterangan'] ?? null,
                'status'        => 'AKTIF',
            ] + $this->auditFieldsBaru($userName) + $this->deviceFields();

            MasterDivisi::create($dataDivisi);

            $this->createRiwayatDivisi(
                $kdDivisi,
                'DIBUAT',
                null,
                $this->buildSnapshotDivisi($dataDivisi) + ['nama_perusahaan' => $perusahaan->nama],
                now()->toDateString(),
                null,
                $userName,
            );

            DB::commit();

            return [
                'status'  => true,
                'message' => 'Divisi berhasil dibuat',
                'data'    => ['kd_divisi' => $kdDivisi],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('createDivisi failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat membuat divisi',
            ];
        }
    }

    public function updateDivisi(string $kdDivisi, array $data, string $userName)
    {
        try {
            DB::beginTransaction();

            $divisi = MasterDivisi::where('kd_divisi', $kdDivisi)->lockForUpdate()->first();

            if (!$divisi) {
                DB::rollBack();
                return ['status' => false, 'code' => 404, 'message' => 'Divisi tidak ditemukan'];
            }

            $data = $this->sanitizeData($data);

            $kodeSudahDipakai = MasterDivisi::where('kd_perusahaan', $divisi->kd_perusahaan)
                ->whereRaw('LOWER(kode) = ?', [strtolower($data['kode'])])
                ->where('kd_divisi', '!=', $kdDivisi)
                ->exists();

            if ($kodeSudahDipakai) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Kode divisi sudah dipakai di perusahaan ini'];
            }

            $dataLama = $divisi->only(['kode', 'nama_divisi', 'keterangan']);
            $dataBaru = [
                'kode'        => $data['kode'],
                'nama_divisi' => $data['nama_divisi'],
                'keterangan'  => $data['keterangan'] ?? null,
            ];

            $perubahanRiwayat = array_filter([
                'UBAH_NAMA'       => $this->buildSelisihData($dataLama, $dataBaru, ['nama_divisi']),
                'UBAH_KODE'       => $this->buildSelisihData($dataLama, $dataBaru, ['kode']),
                'UBAH_KETERANGAN' => $this->buildSelisihData($dataLama, $dataBaru, ['keterangan']),
            ]);

            if (!$perubahanRiwayat) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Tidak ada perubahan yang disimpan'];
            }

            $divisi->update($dataBaru);

            $tglBerlaku = $data['tgl_berlaku'] ?? now()->toDateString();

            foreach ($perubahanRiwayat as $kodeJenis => [$nilaiLama, $nilaiBaru]) {
                $this->createRiwayatDivisi($kdDivisi, $kodeJenis, $nilaiLama, $nilaiBaru, $tglBerlaku, $data['alasan'] ?? null, $userName);
            }

            DB::commit();

            return [
                'status'  => true,
                'message' => 'Data divisi berhasil diperbarui',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('updateDivisi failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat memperbarui divisi' . $e->getMessage(),
            ];
        }
    }

    public function updateIndukDivisi(string $kdDivisi, array $data, string $userName)
    {
        try {
            DB::beginTransaction();

            $data = $this->sanitizeData($data);

            $divisi = MasterDivisi::where('kd_divisi', $kdDivisi)->lockForUpdate()->first();

            if (!$divisi) {
                DB::rollBack();
                return ['status' => false, 'code' => 404, 'message' => 'Divisi tidak ditemukan'];
            }

            $kdIndukBaru = $data['kd_induk'] ?? null;

            if ($kdIndukBaru === $divisi->kd_induk) {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Induk baru sama dengan induk saat ini'];
            }

            $indukBaru = null;

            if ($kdIndukBaru) {
                $indukBaru = MasterDivisi::find($kdIndukBaru);

                if (!$indukBaru || $indukBaru->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induk baru tidak ditemukan atau tidak aktif'];
                }

                if ($indukBaru->kd_perusahaan !== $divisi->kd_perusahaan) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Divisi hanya dapat dipindahkan di dalam perusahaan yang sama'];
                }

                // Aturan 3: bukan diri sendiri atau turunannya
                if ($kdIndukBaru === $kdDivisi || in_array($kdIndukBaru, $this->getDescendantIds($kdDivisi), true)) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Tidak boleh dipindahkan ke bawah dirinya sendiri atau turunannya'];
                }
            }

            $indukLama = $divisi->kd_induk ? MasterDivisi::find($divisi->kd_induk) : null;

            $divisi->update(['kd_induk' => $kdIndukBaru]);

            $this->createRiwayatDivisi(
                $kdDivisi,
                'PINDAH_INDUK',
                ['kd_induk' => $indukLama?->kd_divisi, 'nama_induk' => $indukLama?->nama_divisi],
                ['kd_induk' => $indukBaru?->kd_divisi, 'nama_induk' => $indukBaru?->nama_divisi],
                $data['tgl_berlaku'],
                $data['alasan'] ?? null,
                $userName,
            );

            DB::commit();

            return [
                'status'  => true,
                'message' => 'Induk divisi berhasil diubah',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('updateIndukDivisi failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengubah induk divisi' . $e->getMessage(),
            ];
        }
    }

    public function toggleStatusDivisi(string $kdDivisi, array $data, string $userName)
    {
        try {
            DB::beginTransaction();

            $data = $this->sanitizeData($data);

            $divisi = MasterDivisi::where('kd_divisi', $kdDivisi)->lockForUpdate()->first();

            if (!$divisi) {
                DB::rollBack();
                return ['status' => false, 'code' => 404, 'message' => 'Divisi tidak ditemukan'];
            }

            $tglBerlaku = $data['tgl_berlaku'];
            $alasan     = $data['alasan'] ?? null;

            if ($divisi->status === 'AKTIF') {
                // Aturan 1: menonaktifkan wajib disertai alasan
                if (!$alasan || mb_strlen($alasan) < 5) {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Alasan wajib diisi, minimal 5 karakter'];
                }

                $punyaSubDivisiAktif = MasterDivisi::where('kd_induk', $kdDivisi)
                    ->where('status', 'AKTIF')
                    ->exists();

                if ($punyaSubDivisiAktif) {
                    DB::rollBack();
                    return [
                        'status'  => false,
                        'code'    => 422,
                        'message' => 'Masih memiliki sub-divisi aktif. Nonaktifkan atau pindahkan sub-divisi tersebut terlebih dahulu',
                    ];
                }

                // Aturan 2b: departemen aktif di bawah divisi harus dinonaktifkan atau dipindah dulu
                $daftarDepartemenAktif = MasterDepartemen::where('kd_divisi', $kdDivisi)
                    ->where('status', 'AKTIF')
                    ->orderBy('nama_departemen', 'ASC')
                    ->pluck('nama_departemen');

                if ($daftarDepartemenAktif->isNotEmpty()) {
                    $namaTampil = $daftarDepartemenAktif->take(5)->implode(', ');
                    $sisa       = $daftarDepartemenAktif->count() - 5;
                    $ringkasan  = $sisa > 0 ? $namaTampil . ', dan ' . $sisa . ' lainnya' : $namaTampil;

                    DB::rollBack();
                    return [
                        'status'  => false,
                        'code'    => 422,
                        'message' => 'Masih memiliki departemen aktif: ' . $ringkasan . '. Nonaktifkan atau pindahkan departemen tersebut terlebih dahulu',
                    ];
                }

                $divisi->update(['status' => 'TIDAK']);

                $this->createRiwayatDivisi($kdDivisi, 'NONAKTIF', ['status' => 'AKTIF'], ['status' => 'TIDAK'], $tglBerlaku, $alasan, $userName);

                DB::commit();

                return ['status' => true, 'message' => 'Divisi berhasil dinonaktifkan'];
            }

            // Aturan 3: perusahaan pemilik harus aktif
            $perusahaan = MasterPerusahaan::find($divisi->kd_perusahaan);

            if (!$perusahaan || $perusahaan->status !== 'AKTIF') {
                DB::rollBack();
                return ['status' => false, 'code' => 422, 'message' => 'Perusahaan pemilik divisi ini masih nonaktif'];
            }

            // Aturan 4: induk harus aktif
            if ($divisi->kd_induk) {
                $indukDivisi = MasterDivisi::find($divisi->kd_induk);

                if (!$indukDivisi || $indukDivisi->status !== 'AKTIF') {
                    DB::rollBack();
                    return ['status' => false, 'code' => 422, 'message' => 'Induknya masih nonaktif. Aktifkan induknya terlebih dahulu'];
                }
            }

            $divisi->update(['status' => 'AKTIF']);

            $this->createRiwayatDivisi($kdDivisi, 'AKTIFKAN', ['status' => 'TIDAK'], ['status' => 'AKTIF'], $tglBerlaku, $alasan, $userName);

            DB::commit();

            return ['status' => true, 'message' => 'Divisi berhasil diaktifkan kembali'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('toggleStatusDivisi failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengubah status divisi',
            ];
        }
    }
}
