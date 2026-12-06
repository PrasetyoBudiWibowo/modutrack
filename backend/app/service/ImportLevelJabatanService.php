<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterLevelJabatan;
use App\Service\Concerns\GeneratesAuditData;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportLevelJabatanService
{
    use GeneratesAuditData;

    private const NAMA_SHEET_DATA_LEVEL = 'LEVEL_JABATAN';
    private const BATAS_BARIS_LEVEL     = 500;

    private const KOLOM_TEMPLATE_LEVEL = [
        'KODE',
        'NAMA',
        'URUTAN',
        'KETERANGAN',
    ];

    private function generateNomorAwalLevel(): int
    {
        $prefix = 'LVJ-' . now()->format('Ym') . '-';

        $terakhir = MasterLevelJabatan::where('kd_level_jabatan', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_level_jabatan', 'DESC')
            ->first();

        $nomorAwal = $terakhir ? intval(substr($terakhir->kd_level_jabatan, -4)) + 1 : 0;

        return $nomorAwal;
    }

    private function formatKdLevel(int $nomor): string
    {
        $kd = 'LVJ-' . now()->format('Ym') . '-' . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);

        return $kd;
    }

    private function bersihkanTeksLevel($nilai): string
    {
        $teks = trim(strip_tags((string) $nilai));

        return $teks;
    }

    private function normalisasiTeksLevel($nilai): string
    {
        $teks = mb_strtoupper(preg_replace('/\s+/', ' ', $this->bersihkanTeksLevel($nilai)), 'UTF-8');

        return $teks;
    }

    // Sel angka di Excel bisa terbaca 3 atau 3.0, keduanya dianggap "3"
    private function normalisasiUrutanLevel($nilai): string
    {
        if (is_float($nilai) && floor($nilai) === $nilai) {
            return (string) (int) $nilai;
        }

        $urutan = $this->bersihkanTeksLevel($nilai);

        return $urutan;
    }

    private function readBarisExcelLevel(string $pathFile): array
    {
        $spreadsheet = IOFactory::load($pathFile);
        $sheetData   = $spreadsheet->getSheetByName(self::NAMA_SHEET_DATA_LEVEL) ?? $spreadsheet->getSheet(0);
        $semuaBaris  = $sheetData->toArray(null, true, false, false);

        $judulFile = array_map(
            fn($judul) => strtoupper($this->bersihkanTeksLevel($judul)),
            array_slice($semuaBaris[0] ?? [], 0, count(self::KOLOM_TEMPLATE_LEVEL))
        );

        if ($judulFile !== self::KOLOM_TEMPLATE_LEVEL) {
            return ['format_valid' => false, 'rows' => []];
        }

        $daftarBaris = [];

        foreach (array_slice($semuaBaris, 1, null, true) as $indeks => $sel) {
            $baris = [
                'baris'      => $indeks + 1,
                'kode'       => $this->normalisasiTeksLevel($sel[0] ?? ''),
                'nama'       => $this->normalisasiTeksLevel($sel[1] ?? ''),
                'urutan'     => $this->normalisasiUrutanLevel($sel[2] ?? ''),
                'keterangan' => $this->normalisasiTeksLevel($sel[3] ?? ''),
            ];

            $barisKosong = $baris['kode'] === ''
                && $baris['nama'] === ''
                && $baris['urutan'] === ''
                && $baris['keterangan'] === '';

            if (!$barisKosong) {
                $daftarBaris[] = $baris;
            }
        }

        return ['format_valid' => true, 'rows' => $daftarBaris];
    }

    private function validasiBarisLevel(array $daftarBaris): array
    {
        $log = AppLogger::getLogger('IMPORT-LEVEL-JABATAN-VALIDASI');
        $log->info("<=== MULAI PROSES VALIDASI " . count($daftarBaris) . " BARIS IMPORT LEVEL JABATAN =====>");

        $kodeLama = MasterLevelJabatan::pluck('kode')->mapWithKeys(fn($kode) => [mb_strtolower($kode) => true])->all();
        $namaLama = MasterLevelJabatan::pluck('nama')->mapWithKeys(fn($nama) => [mb_strtolower($nama) => true])->all();

        $kodeDiFile = [];
        $namaDiFile = [];

        $jumlahBermasalah = 0;

        foreach ($daftarBaris as $indeks => $baris) {
            $pesan = [];

            if ($baris['kode'] === '') {
                $pesan[] = 'Kode kosong';
            } elseif (mb_strlen($baris['kode']) > 30) {
                $pesan[] = 'Kode maksimal 30 karakter';
            } elseif (!preg_match('/^[A-Z0-9-]+$/', $baris['kode'])) {
                $pesan[] = 'Kode hanya boleh huruf, angka, dan tanda hubung (tanpa spasi)';
            }

            if ($baris['nama'] === '') {
                $pesan[] = 'Nama kosong';
            } elseif (mb_strlen($baris['nama']) > 100) {
                $pesan[] = 'Nama maksimal 100 karakter';
            }

            if ($baris['urutan'] === '') {
                $pesan[] = 'Urutan kosong';
            } elseif (!ctype_digit($baris['urutan']) || (int) $baris['urutan'] < 1 || (int) $baris['urutan'] > 99) {
                $pesan[] = 'Urutan harus angka bulat 1 sampai 99';
            }

            if (mb_strlen($baris['keterangan']) > 500) {
                $pesan[] = 'Keterangan maksimal 500 karakter';
            }

            if ($baris['kode'] !== '') {
                $kunciKode = mb_strtolower($baris['kode']);

                if (isset($kodeLama[$kunciKode])) {
                    $pesan[] = 'Kode sudah dipakai level yang sudah ada';
                } elseif (isset($kodeDiFile[$kunciKode])) {
                    $pesan[] = 'Kode kembar dengan baris ' . $kodeDiFile[$kunciKode];
                } else {
                    $kodeDiFile[$kunciKode] = $baris['baris'];
                }
            }

            if ($baris['nama'] !== '') {
                $kunciNama = mb_strtolower($baris['nama']);

                if (isset($namaLama[$kunciNama])) {
                    $pesan[] = 'Nama sudah dipakai level yang sudah ada';
                } elseif (isset($namaDiFile[$kunciNama])) {
                    $pesan[] = 'Nama kembar dengan baris ' . $namaDiFile[$kunciNama];
                } else {
                    $namaDiFile[$kunciNama] = $baris['baris'];
                }
            }

            $daftarBaris[$indeks]['pesan'] = $pesan;
            $daftarBaris[$indeks]['valid'] = count($pesan) === 0;

            if (count($pesan) > 0) {
                $jumlahBermasalah++;
                $log->warning('Baris ' . $baris['baris'] . ' bermasalah: ' . implode('; ', $pesan));
            }
        }

        $log->info("=== SELESAI VALIDASI: " . (count($daftarBaris) - $jumlahBermasalah) . " valid, " . $jumlahBermasalah . " bermasalah ===");

        return $daftarBaris;
    }

    public function getTemplateImportLevelJabatan(): string
    {
        $log = AppLogger::getLogger('IMPORT-LEVEL-JABATAN-TEMPLATE');
        $log->info("<=== MULAI PROSES BUAT TEMPLATE IMPORT LEVEL JABATAN =====>");

        $spreadsheet = new Spreadsheet();

        // Sheet 1: tempat mengisi data
        $sheetData = $spreadsheet->getActiveSheet();
        $sheetData->setTitle(self::NAMA_SHEET_DATA_LEVEL);

        foreach (self::KOLOM_TEMPLATE_LEVEL as $indeks => $judul) {
            $sheetData->setCellValue([$indeks + 1, 1], $judul);
        }

        $sheetData->getStyle('A1:D1')->getFont()->setBold(true);
        $sheetData->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheetData->getStyle('A2:D' . (self::BATAS_BARIS_LEVEL + 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheetData->freezePane('A2');

        foreach (['A' => 20, 'B' => 40, 'C' => 12, 'D' => 50] as $kolom => $lebar) {
            $sheetData->getColumnDimension($kolom)->setWidth($lebar);
        }

        // Sheet 2: petunjuk
        $sheetPetunjuk = $spreadsheet->createSheet();
        $sheetPetunjuk->setTitle('PETUNJUK');

        $barisPetunjuk = [
            ['PETUNJUK PENGISIAN'],
            [''],
            ['KODE', 'Wajib. Maksimal 30 karakter, hanya huruf, angka, dan tanda hubung (tanpa spasi). Tidak boleh sama dengan level lain, huruf besar atau kecil dianggap sama.'],
            ['NAMA', 'Wajib. Maksimal 100 karakter. Tidak boleh sama dengan level lain.'],
            ['URUTAN', 'Wajib. Angka bulat 1 sampai 99. Angka 1 adalah level tertinggi, makin besar angkanya makin rendah levelnya. Boleh ada beberapa level dengan urutan yang sama.'],
            ['KETERANGAN', 'Opsional. Maksimal 500 karakter.'],
            [''],
            ['Contoh isian'],
            ['DIR', 'DIREKTUR', '1', 'PIMPINAN TERTINGGI'],
            ['MGR', 'MANAJER', '2', ''],
            ['SPV', 'SUPERVISOR', '3', ''],
            ['STF', 'STAF', '4', ''],
            [''],
            ['Isi data hanya di sheet ' . self::NAMA_SHEET_DATA_LEVEL . '. Maksimal ' . self::BATAS_BARIS_LEVEL . ' baris per file. Semua huruf akan diubah menjadi huruf besar.'],
            ['Level berlaku untuk semua perusahaan. Jika ada satu saja baris yang bermasalah, tidak ada data yang diimport.'],
        ];

        foreach ($barisPetunjuk as $indeks => $nilaiBaris) {
            foreach ($nilaiBaris as $urutan => $nilai) {
                $sheetPetunjuk->setCellValue([$urutan + 1, $indeks + 1], $nilai);
            }
        }

        $sheetPetunjuk->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheetPetunjuk->getStyle('A8')->getFont()->setBold(true);
        $sheetPetunjuk->getColumnDimension('A')->setWidth(20);
        $sheetPetunjuk->getColumnDimension('B')->setWidth(110);
        $sheetPetunjuk->getStyle('B3:B6')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        $spreadsheet->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        $log->info("=== BERHASIL BUAT TEMPLATE IMPORT LEVEL JABATAN ===");

        return $isiFile;
    }

    public function getPreviewImportLevelJabatan(string $pathFile): array
    {
        $log = AppLogger::getLogger('IMPORT-LEVEL-JABATAN-PREVIEW');

        try {
            $log->info("<=== MULAI PROSES PEMERIKSAAN FILE IMPORT LEVEL JABATAN =====>");

            $hasilBaca = $this->readBarisExcelLevel($pathFile);

            if (!$hasilBaca['format_valid']) {
                $log->warning('Format file tidak sesuai template (judul kolom tidak cocok)');

                return ['status' => false, 'code' => 422, 'message' => 'Format file tidak sesuai template. Unduh template terbaru lalu isi ulang'];
            }

            $daftarBaris = $hasilBaca['rows'];
            $log->info("berhasil baca file, jumlah baris terisi: " . count($daftarBaris));

            if (count($daftarBaris) === 0) {
                $log->warning('File tidak berisi data');

                return ['status' => false, 'code' => 422, 'message' => 'File tidak berisi data'];
            }

            if (count($daftarBaris) > self::BATAS_BARIS_LEVEL) {
                $log->warning('Jumlah baris melebihi batas: ' . count($daftarBaris));

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_LEVEL . ' baris per file'];
            }

            $hasilValidasi = $this->validasiBarisLevel($daftarBaris);

            $barisTampil = array_map(fn($baris) => [
                'baris'      => $baris['baris'],
                'kode'       => $baris['kode'],
                'nama'       => $baris['nama'],
                'urutan'     => $baris['urutan'],
                'keterangan' => $baris['keterangan'],
                'valid'      => $baris['valid'],
                'pesan'      => $baris['pesan'],
            ], $hasilValidasi);

            $jumlahValid = count(array_filter($barisTampil, fn($baris) => $baris['valid']));

            $log->info("=== SELESAI PEMERIKSAAN FILE IMPORT LEVEL JABATAN: " . $jumlahValid . " valid, " . (count($barisTampil) - $jumlahValid) . " bermasalah ===");

            return [
                'status' => true,
                'data'   => [
                    'total'   => count($barisTampil),
                    'valid'   => $jumlahValid,
                    'invalid' => count($barisTampil) - $jumlahValid,
                    'rows'    => $barisTampil,
                ],
            ];
        } catch (\Throwable $e) {
            $log->error('PEMERIKSAAN FILE IMPORT LEVEL JABATAN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'File tidak dapat dibaca. Pastikan file berformat .xlsx dan sesuai template',
            ];
        }
    }

    public function createImportLevelJabatan(string $pathFile, string $userName): array
    {
        $log = AppLogger::getLogger('IMPORT-LEVEL-JABATAN-SIMPAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES SIMPAN IMPORT LEVEL JABATAN OLEH " . $userName . " =====>");

            $hasilBaca = $this->readBarisExcelLevel($pathFile);

            if (!$hasilBaca['format_valid']) {
                DB::rollBack();
                $log->warning('Format file tidak sesuai template, proses dibatalkan');

                return ['status' => false, 'code' => 422, 'message' => 'Format file tidak sesuai template. Unduh template terbaru lalu isi ulang'];
            }

            $daftarBaris = $hasilBaca['rows'];
            $log->info("berhasil baca file, jumlah baris terisi: " . count($daftarBaris));

            if (count($daftarBaris) === 0) {
                DB::rollBack();
                $log->warning('File tidak berisi data, proses dibatalkan');

                return ['status' => false, 'code' => 422, 'message' => 'File tidak berisi data'];
            }

            if (count($daftarBaris) > self::BATAS_BARIS_LEVEL) {
                DB::rollBack();
                $log->warning('Jumlah baris melebihi batas (' . count($daftarBaris) . '), proses dibatalkan');

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_LEVEL . ' baris per file'];
            }

            $hasilValidasi = $this->validasiBarisLevel($daftarBaris);

            $adaBarisBermasalah = count(array_filter($hasilValidasi, fn($baris) => !$baris['valid'])) > 0;

            if ($adaBarisBermasalah) {
                DB::rollBack();
                $log->warning('Masih ada baris bermasalah, tidak ada data yang disimpan');

                return ['status' => false, 'code' => 422, 'message' => 'Masih ada baris yang bermasalah. Tidak ada data yang diimport'];
            }

            $nomorLevel = $this->generateNomorAwalLevel();
            $log->info("berhasil buat code PK level jabatan");

            foreach ($hasilValidasi as $baris) {
                MasterLevelJabatan::create([
                    'kd_level_jabatan' => $this->formatKdLevel($nomorLevel++),
                    'kode'             => $baris['kode'],
                    'nama'             => $baris['nama'],
                    'urutan'           => (int) $baris['urutan'],
                    'keterangan'       => $baris['keterangan'] === '' ? null : $baris['keterangan'],
                    'status'           => 'AKTIF',
                ] + $this->auditFieldsBaru($userName) + $this->deviceFields());
            }

            DB::commit();

            $log->info("=== BERHASIL SIMPAN IMPORT LEVEL JABATAN: " . count($hasilValidasi) . " level ===");

            return [
                'status'  => true,
                'message' => count($hasilValidasi) . ' level jabatan berhasil diimport',
                'data'    => ['jumlah' => count($hasilValidasi)],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('SIMPAN IMPORT LEVEL JABATAN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengimport level jabatan. Tidak ada data yang tersimpan',
            ];
        }
    }
}
