<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterLevelJabatan;
use App\Service\Concerns\GeneratesAuditData;
use App\Service\Concerns\NormalizesText;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class LevelJabatanService
{
    use GeneratesAuditData, NormalizesText;

    private function generateKdLevelJabatan(): string
    {
        $kdLevelJabatan = $this->nextCode(MasterLevelJabatan::class, 'kd_level_jabatan', 'LVJ');

        return $kdLevelJabatan;
    }

    private function sanitizeData(array $data): array
    {
        $dataBersih = $this->bersihkanTeks($data, ['keterangan'], ['kode', 'nama']);

        return $dataBersih;
    }

    public function getAllLevelJabatan(): array
    {
        $daftarLevel = MasterLevelJabatan::orderBy('urutan', 'ASC')
            ->orderBy('nama', 'ASC')
            ->get()
            ->map(fn($level) => $level->only([
                'kd_level_jabatan',
                'kode',
                'nama',
                'urutan',
                'keterangan',
                'status',
            ]))
            ->values()
            ->all();

        return $daftarLevel;
    }

    public function createLevelJabatan(array $data, string $userName): array
    {
        $log = AppLogger::getLogger('BUAT-LEVEL-JABATAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES BUAT LEVEL JABATAN =====>");

            $data = $this->sanitizeData($data);

            $kodeSudahDipakai = MasterLevelJabatan::whereRaw('LOWER(kode) = ?', [mb_strtolower($data['kode'])])->exists();

            if ($kodeSudahDipakai) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Kode level sudah dipakai'];
            }

            $namaSudahDipakai = MasterLevelJabatan::whereRaw('LOWER(nama) = ?', [mb_strtolower($data['nama'])])->exists();

            if ($namaSudahDipakai) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Nama level sudah dipakai'];
            }

            $kdLevelJabatan = $this->generateKdLevelJabatan();

            MasterLevelJabatan::create([
                'kd_level_jabatan' => $kdLevelJabatan,
                'kode'             => $data['kode'],
                'nama'             => $data['nama'],
                'urutan'           => (int) $data['urutan'],
                'keterangan'       => $data['keterangan'] ?? null,
                'status'           => 'AKTIF',
            ] + $this->auditFieldsBaru($userName) + $this->deviceFields());

            DB::commit();

            $log->info("=== BERHASIL BUAT LEVEL JABATAN === " . $kdLevelJabatan);

            return [
                'status'  => true,
                'message' => 'Level jabatan berhasil dibuat',
                'data'    => ['kd_level_jabatan' => $kdLevelJabatan],
            ];
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();
            $log->warning('BUAT LEVEL JABATAN DITOLAK (DUPLIKAT): ' . $e->getMessage());

            return ['status' => false, 'code' => 422, 'message' => 'Kode atau nama level sudah dipakai'];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('BUAT LEVEL JABATAN GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat membuat level jabatan'];
        }
    }

    public function updateLevelJabatan(string $kdLevelJabatan, array $data, string $userName): array
    {
        $log = AppLogger::getLogger('UBAH-LEVEL-JABATAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES UBAH LEVEL JABATAN =====>");

            $level = MasterLevelJabatan::where('kd_level_jabatan', $kdLevelJabatan)->lockForUpdate()->first();

            if (!$level) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Level jabatan tidak ditemukan'];
            }

            $data = $this->sanitizeData($data);

            $kodeSudahDipakai = MasterLevelJabatan::whereRaw('LOWER(kode) = ?', [mb_strtolower($data['kode'])])
                ->where('kd_level_jabatan', '!=', $kdLevelJabatan)
                ->exists();

            if ($kodeSudahDipakai) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Kode level sudah dipakai'];
            }

            $namaSudahDipakai = MasterLevelJabatan::whereRaw('LOWER(nama) = ?', [mb_strtolower($data['nama'])])
                ->where('kd_level_jabatan', '!=', $kdLevelJabatan)
                ->exists();

            if ($namaSudahDipakai) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Nama level sudah dipakai'];
            }

            $dataBaru = [
                'kode'       => $data['kode'],
                'nama'       => $data['nama'],
                'urutan'     => (int) $data['urutan'],
                'keterangan' => $data['keterangan'] ?? null,
            ];

            $adaPerubahan = $level->kode !== $dataBaru['kode']
                || $level->nama !== $dataBaru['nama']
                || (int) $level->urutan !== $dataBaru['urutan']
                || ($level->keterangan ?? null) !== $dataBaru['keterangan'];

            if (!$adaPerubahan) {
                DB::rollBack();

                return ['status' => false, 'code' => 422, 'message' => 'Tidak ada perubahan yang disimpan'];
            }

            $level->update($dataBaru);

            DB::commit();

            $log->info("=== BERHASIL UBAH LEVEL JABATAN === " . $kdLevelJabatan . ' | OLEH ' . $userName);

            return ['status' => true, 'message' => 'Level jabatan berhasil diperbarui'];
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();
            $log->warning('UBAH LEVEL JABATAN DITOLAK (DUPLIKAT): ' . $e->getMessage());

            return ['status' => false, 'code' => 422, 'message' => 'Kode atau nama level sudah dipakai'];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('UBAH LEVEL JABATAN GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat mengubah level jabatan'];
        }
    }

    public function toggleStatusLevelJabatan(string $kdLevelJabatan, string $userName): array
    {
        $log = AppLogger::getLogger('STATUS-LEVEL-JABATAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES UBAH STATUS LEVEL JABATAN =====>");

            $level = MasterLevelJabatan::where('kd_level_jabatan', $kdLevelJabatan)->lockForUpdate()->first();

            if (!$level) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Level jabatan tidak ditemukan'];
            }

            $statusBaru = $level->status === 'AKTIF' ? 'TIDAK' : 'AKTIF';

            $level->update(['status' => $statusBaru]);

            DB::commit();

            $log->info("=== BERHASIL UBAH STATUS LEVEL JABATAN === " . $kdLevelJabatan . ' | ' . $statusBaru . ' | OLEH ' . $userName);

            return [
                'status'  => true,
                'message' => $statusBaru === 'AKTIF' ? 'Level jabatan berhasil diaktifkan' : 'Level jabatan berhasil dinonaktifkan',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('UBAH STATUS LEVEL JABATAN GAGAL: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat mengubah status level jabatan'];
        }
    }
}
