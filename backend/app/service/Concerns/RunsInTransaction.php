<?php

namespace App\Service\Concerns;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait RunsInTransaction
{
    protected function gagal(string $pesan, int $kode = 422): never
    {
        throw new \DomainException($pesan, $kode);
    }

    protected function pastikan(mixed $kondisi, string $pesan, int $kode = 422): void
    {
        if (!$kondisi) {
            $this->gagal($pesan, $kode);
        }
    }

    protected function transaksi(string $label, Closure $aksi, array $pesanUnik = []): array
    {
        try {
            $hasil = DB::transaction($aksi);

            return ['status' => true] + $hasil;
        } catch (\DomainException $e) {
            return ['status' => false, 'code' => $e->getCode() ?: 422, 'message' => $e->getMessage()];
        } catch (UniqueConstraintViolationException $e) {
            foreach ($pesanUnik as $fragmen => $pesan) {
                if (str_contains($e->getMessage(), $fragmen)) {
                    return ['status' => false, 'code' => 422, 'message' => $pesan];
                }
            }

            Log::error("$label gagal: " . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => config('app.debug')
                    ? "Terjadi kesalahan: " . $e->getMessage()
                    : 'Terjadi kesalahan saat memproses data',
            ];
        } catch (\Throwable $e) {
            // Pembatas tumpang tindih di database (EXCLUDE USING gist) menolak dengan SQLSTATE 23P01.
            // Biasanya sudah tertangkap pemeriksaan di service; ini jaring pengaman terakhir.
            if ($e instanceof QueryException && str_contains($e->getMessage(), 'SQLSTATE[23P01]')) {
                return ['status' => false, 'code' => 422, 'message' => 'Periode bertabrakan dengan data yang sudah ada'];
            }

            Log::error("$label gagal: " . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => config('app.debug')
                    ? "Terjadi kesalahan: " . $e->getMessage()
                    : 'Terjadi kesalahan saat memproses data',
            ];
        }
    }
}
