<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterDivisi;
use App\Models\MasterJenisRiwayatDivisi;
use App\Models\MasterPerusahaan;
use App\Models\RiwayatDivisi;
use App\Service\Concerns\GeneratesAuditData;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportService
{
    use GeneratesAuditData;

    private const NAMA_SHEET_DATA_DIVISI = 'DIVISI';
    private const BATAS_BARIS     = 1000;

    private const KOLOM_TEMPLATE_DIVISI = [
        'NAMA_PERUSAHAAN',
        'KODE_DIVISI',
        'NAMA_DIVISI',
        'KODE_INDUK',
        'KETERANGAN',
    ];

    private function generateKdDivisiAwal(): int
    {
        $prefix = 'DIV-' . now()->format('Ym') . '-';

        $terakhir = MasterDivisi::where('kd_divisi', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_divisi', 'DESC')
            ->first();

        $nomorTerakhir = $terakhir ? intval(substr($terakhir->kd_divisi, -4)) + 1 : 0;

        return $nomorTerakhir;
    }

    private function generateKdRiwayatDivisiAwal(): int
    {
        $prefix = 'RWD-' . now()->format('Ym') . '-';

        $terakhir = RiwayatDivisi::where('kd_riwayat_divisi', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_riwayat_divisi', 'DESC')
            ->first();

        $nomorTerakhir = $terakhir ? intval(substr($terakhir->kd_riwayat_divisi, -4)) + 1 : 0;

        return $nomorTerakhir;
    }

    private function formatKd(string $awalan, int $nomor): string
    {
        $kd = $awalan . now()->format('Ym') . '-' . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);

        return $kd;
    }

    private function bersihkanTeks($nilai): string
    {
        $teks = trim(strip_tags((string) $nilai));

        return $teks;
    }

    private function normalisasiNama($nilai): string
    {
        $nama = mb_strtoupper(preg_replace('/\s+/', ' ', $this->bersihkanTeks($nilai)));

        return $nama;
    }

    private function buatKunci(string $kdPerusahaan, string $kode): string
    {
        $kunci = $kdPerusahaan . '|' . strtolower($kode);

        return $kunci;
    }

    private function readBarisExcelDivisi(string $pathFile): array
    {
        $spreadsheet = IOFactory::load($pathFile);
        $sheetData   = $spreadsheet->getSheetByName(self::NAMA_SHEET_DATA_DIVISI) ?? $spreadsheet->getSheet(0);
        $semuaBaris  = $sheetData->toArray(null, true, false, false);

        $judulFile = array_map(
            fn($judul) => strtoupper($this->bersihkanTeks($judul)),
            array_slice($semuaBaris[0] ?? [], 0, count(self::KOLOM_TEMPLATE_DIVISI))
        );

        if ($judulFile !== self::KOLOM_TEMPLATE_DIVISI) {
            return ['format_valid' => false, 'rows' => []];
        }

        $daftarBaris = [];

        foreach (array_slice($semuaBaris, 1, null, true) as $indeks => $sel) {
            $baris = [
                'baris'           => $indeks + 1,
                'nama_perusahaan' => $this->normalisasiNama($sel[0] ?? ''),
                'kode'            => strtoupper($this->bersihkanTeks($sel[1] ?? '')),
                'nama_divisi'     => mb_strtoupper($this->bersihkanTeks($sel[2] ?? '')),
                'kode_induk'      => strtoupper($this->bersihkanTeks($sel[3] ?? '')),
                'keterangan'      => mb_strtoupper($this->bersihkanTeks($sel[4] ?? '')),
            ];

            $barisKosong = $baris['nama_perusahaan'] === ''
                && $baris['kode'] === ''
                && $baris['nama_divisi'] === ''
                && $baris['kode_induk'] === ''
                && $baris['keterangan'] === '';

            if (!$barisKosong) {
                $daftarBaris[] = $baris;
            }
        }

        return ['format_valid' => true, 'rows' => $daftarBaris];
    }

    private function validasiBarisDivisi(array $daftarBaris): array
    {
        $log = AppLogger::getLogger('IMPORT-DIVISI-VALIDASI');
        $log->info("<=== MULAI PROSES VALIDASI " . count($daftarBaris) . " BARIS IMPORT DIVISI =====>");

        $daftarPerusahaanAktif = MasterPerusahaan::where('status', 'AKTIF')->get(['kd_perusahaan', 'nama']);

        $perusahaanPerNama = $daftarPerusahaanAktif->groupBy(fn($perusahaan) => $this->normalisasiNama($perusahaan->nama));

        $divisiLama = MasterDivisi::whereIn('kd_perusahaan', $daftarPerusahaanAktif->pluck('kd_perusahaan'))
            ->get(['kd_divisi', 'kd_perusahaan', 'kode', 'status'])
            ->keyBy(fn($divisi) => $this->buatKunci($divisi->kd_perusahaan, $divisi->kode));

        // Tahap 1: validasi per baris dan catat kode yang dibuat di file
        $kunciDiFile = [];

        foreach ($daftarBaris as $indeks => $baris) {
            $pesan = [];

            $daftarBaris[$indeks]['kd_perusahaan'] = null;
            $daftarBaris[$indeks]['kunci']         = null;

            $kandidatPerusahaan = $baris['nama_perusahaan'] === '' ? collect() : $perusahaanPerNama->get($baris['nama_perusahaan'], collect());
            $perusahaan         = $kandidatPerusahaan->count() === 1 ? $kandidatPerusahaan->first() : null;

            if ($baris['nama_perusahaan'] === '') {
                $pesan[] = 'Nama perusahaan kosong';
            } elseif ($kandidatPerusahaan->count() === 0) {
                $pesan[] = 'Nama perusahaan tidak ditemukan atau tidak aktif';
            } elseif ($kandidatPerusahaan->count() > 1) {
                $pesan[] = 'Nama perusahaan dipakai lebih dari satu unit, hubungi admin untuk memastikan unit yang dimaksud';
            }

            if ($baris['kode'] === '') {
                $pesan[] = 'Kode divisi kosong';
            } elseif (mb_strlen($baris['kode']) > 30 || !preg_match('/^[A-Z0-9-]+$/', $baris['kode'])) {
                $pesan[] = 'Kode divisi maksimal 30 karakter, hanya huruf, angka, dan tanda hubung';
            }

            if ($baris['nama_divisi'] === '') {
                $pesan[] = 'Nama divisi kosong';
            } elseif (mb_strlen($baris['nama_divisi']) > 150) {
                $pesan[] = 'Nama divisi maksimal 150 karakter';
            }

            if (mb_strlen($baris['keterangan']) > 500) {
                $pesan[] = 'Keterangan maksimal 500 karakter';
            }

            if ($perusahaan && $baris['kode'] !== '') {
                $kunci = $this->buatKunci($perusahaan->kd_perusahaan, $baris['kode']);

                $daftarBaris[$indeks]['kd_perusahaan'] = $perusahaan->kd_perusahaan;
                $daftarBaris[$indeks]['kunci']         = $kunci;

                if ($divisiLama->has($kunci)) {
                    $pesan[] = 'Kode divisi sudah dipakai di perusahaan ini';
                } elseif (isset($kunciDiFile[$kunci])) {
                    $pesan[] = 'Kode divisi kembar dengan baris ' . $kunciDiFile[$kunci];
                } else {
                    $kunciDiFile[$kunci] = $baris['baris'];
                }
            }

            $daftarBaris[$indeks]['pesan'] = $pesan;
        }

        // Tahap 2: validasi induk (bisa berasal dari file atau dari data yang sudah ada)
        $barisPerKunci = [];

        foreach ($daftarBaris as $indeks => $baris) {
            if ($baris['kunci'] && !isset($barisPerKunci[$baris['kunci']])) {
                $barisPerKunci[$baris['kunci']] = $indeks;
            }
        }

        foreach ($daftarBaris as $indeks => $baris) {
            $daftarBaris[$indeks]['kunci_induk_file'] = null;
            $daftarBaris[$indeks]['kd_induk_lama']    = null;

            if ($baris['kode_induk'] === '' || !$baris['kd_perusahaan']) {
                continue;
            }

            $kunciInduk = $this->buatKunci($baris['kd_perusahaan'], $baris['kode_induk']);

            if ($kunciInduk === $baris['kunci']) {
                $daftarBaris[$indeks]['pesan'][] = 'Induk tidak boleh sama dengan divisi itu sendiri';
                continue;
            }

            if (isset($barisPerKunci[$kunciInduk])) {
                $daftarBaris[$indeks]['kunci_induk_file'] = $kunciInduk;
                continue;
            }

            $indukLama = $divisiLama->get($kunciInduk);

            if (!$indukLama) {
                $daftarBaris[$indeks]['pesan'][] = 'Induk "' . $baris['kode_induk'] . '" tidak ditemukan di perusahaan ini';
            } elseif ($indukLama->status !== 'AKTIF') {
                $daftarBaris[$indeks]['pesan'][] = 'Induk "' . $baris['kode_induk'] . '" tidak aktif';
            } else {
                $daftarBaris[$indeks]['kd_induk_lama'] = $indukLama->kd_divisi;
            }
        }

        // Tahap 3: deteksi induk melingkar di dalam file
        foreach ($daftarBaris as $indeks => $baris) {
            $sudahDilewati = [];
            $kunciSaatIni  = $baris['kunci'];

            while ($kunciSaatIni) {
                if (isset($sudahDilewati[$kunciSaatIni])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Induk saling berputar (melingkar)';
                    break;
                }

                $sudahDilewati[$kunciSaatIni] = true;
                $indeksSaatIni = $barisPerKunci[$kunciSaatIni] ?? null;
                $kunciSaatIni  = $indeksSaatIni !== null ? $daftarBaris[$indeksSaatIni]['kunci_induk_file'] : null;
            }
        }

        $jumlahBermasalah = 0;

        foreach ($daftarBaris as $indeks => $baris) {
            $daftarBaris[$indeks]['valid'] = count($daftarBaris[$indeks]['pesan']) === 0;

            if (!$daftarBaris[$indeks]['valid']) {
                $jumlahBermasalah++;
                $log->warning('Baris ' . $baris['baris'] . ' bermasalah: ' . implode('; ', $daftarBaris[$indeks]['pesan']));
            }
        }

        $log->info("=== SELESAI VALIDASI: " . (count($daftarBaris) - $jumlahBermasalah) . " valid, " . $jumlahBermasalah . " bermasalah ===");

        return $daftarBaris;
    }

    private function urutkanIndukDivisiDahulu(array $daftarBaris): array
    {
        $sudahDiurutkan = [];
        $kunciSelesai   = [];
        $sisa           = $daftarBaris;

        while (!empty($sisa)) {
            $masihTersisa = [];

            foreach ($sisa as $baris) {
                $indukSiap = $baris['kunci_induk_file'] === null || isset($kunciSelesai[$baris['kunci_induk_file']]);

                if ($indukSiap) {
                    $sudahDiurutkan[]               = $baris;
                    $kunciSelesai[$baris['kunci']] = true;
                } else {
                    $masihTersisa[] = $baris;
                }
            }

            if (count($masihTersisa) === count($sisa)) {
                throw new \RuntimeException('Urutan induk divisi tidak dapat ditentukan');
            }

            $sisa = $masihTersisa;
        }

        return $sudahDiurutkan;
    }

    private function createRiwayatDibuatDivisi(string $kdRiwayat, string $kdDivisi, string $kdJenisRiwayat, array $nilaiBaru, string $userName): void
    {
        RiwayatDivisi::create([
            'kd_riwayat_divisi' => $kdRiwayat,
            'kd_divisi'         => $kdDivisi,
            'kd_jenis_riwayat'  => $kdJenisRiwayat,
            'nama_lama'         => null,
            'nama_baru'         => $nilaiBaru,
            'tgl_berlaku'       => now()->toDateString(),
            'alasan'            => 'Import dari Excel',
        ] + $this->auditFieldsBaru($userName) + $this->deviceFields());
    }

    public function getTemplateImportDivisi(): string
    {
        $log = AppLogger::getLogger('IMPORT-DIVISI-TEMPLATE');
        $log->info("<=== MULAI PROSES BUAT TEMPLATE IMPORT DIVISI =====>");

        $spreadsheet = new Spreadsheet();

        // Sheet 1: tempat mengisi data
        $sheetData = $spreadsheet->getActiveSheet();
        $sheetData->setTitle(self::NAMA_SHEET_DATA_DIVISI);

        foreach (self::KOLOM_TEMPLATE_DIVISI as $indeks => $judul) {
            $sheetData->setCellValue([$indeks + 1, 1], $judul);
        }

        $sheetData->getStyle('A1:E1')->getFont()->setBold(true);
        $sheetData->getStyle('A1:E1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheetData->getStyle('A2:E' . (self::BATAS_BARIS + 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheetData->freezePane('A2');

        foreach (['A' => 40, 'B' => 18, 'C' => 40, 'D' => 18, 'E' => 40] as $kolom => $lebar) {
            $sheetData->getColumnDimension($kolom)->setWidth($lebar);
        }

        // Sheet 2: petunjuk
        $sheetPetunjuk = $spreadsheet->createSheet();
        $sheetPetunjuk->setTitle('PETUNJUK');

        $barisPetunjuk = [
            ['PETUNJUK PENGISIAN'],
            [''],
            ['NAMA_PERUSAHAAN', 'Wajib. Isi dengan nama perusahaan atau cabang persis seperti di sheet DAFTAR_PERUSAHAAN.'],
            ['KODE_DIVISI', 'Wajib. Maksimal 30 karakter, hanya huruf, angka, dan tanda hubung. Harus unik di dalam satu perusahaan.'],
            ['NAMA_DIVISI', 'Wajib. Maksimal 150 karakter.'],
            ['KODE_INDUK', 'Opsional. Kosongkan untuk divisi tingkat atas. Isi dengan KODE_DIVISI induknya (di perusahaan yang sama). Induk boleh berada di baris mana pun di file ini.'],
            ['KETERANGAN', 'Opsional. Maksimal 500 karakter.'],
            [''],
            ['Contoh isian'],
            ['PT CONTOH MAKMUR', 'KEU', 'KEUANGAN', '', 'DIVISI KEUANGAN'],
            ['PT CONTOH MAKMUR', 'AKT', 'AKUNTANSI', 'KEU', ''],
            [''],
            ['Isi data hanya di sheet DIVISI. Maksimal ' . self::BATAS_BARIS . ' baris per file. Semua huruf akan diubah menjadi huruf besar.'],
        ];

        foreach ($barisPetunjuk as $indeks => $nilaiBaris) {
            foreach ($nilaiBaris as $urutan => $nilai) {
                $sheetPetunjuk->setCellValue([$urutan + 1, $indeks + 1], $nilai);
            }
        }

        $sheetPetunjuk->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheetPetunjuk->getStyle('A9')->getFont()->setBold(true);
        $sheetPetunjuk->getColumnDimension('A')->setWidth(24);
        $sheetPetunjuk->getColumnDimension('B')->setWidth(110);
        $sheetPetunjuk->getStyle('B3:B7')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        // Sheet 3: daftar perusahaan aktif
        $sheetPerusahaan = $spreadsheet->createSheet();
        $sheetPerusahaan->setTitle('DAFTAR_PERUSAHAAN');
        $sheetPerusahaan->setCellValue('A1', 'NAMA_PERUSAHAAN');
        $sheetPerusahaan->setCellValue('B1', 'KODE CABANG (INFO)');
        $sheetPerusahaan->getStyle('A1:B1')->getFont()->setBold(true);
        $sheetPerusahaan->getColumnDimension('A')->setWidth(50);
        $sheetPerusahaan->getColumnDimension('B')->setWidth(22);

        $daftarPerusahaan = MasterPerusahaan::where('status', 'AKTIF')
            ->orderBy('nama', 'ASC')
            ->get(['kode_cabang', 'nama']);

        foreach ($daftarPerusahaan as $indeks => $perusahaan) {
            $sheetPerusahaan->setCellValue([1, $indeks + 2], $perusahaan->nama);
            $sheetPerusahaan->setCellValue([2, $indeks + 2], $perusahaan->kode_cabang);
        }

        $log->info("berhasil isi sheet DAFTAR_PERUSAHAAN: " . $daftarPerusahaan->count() . " perusahaan aktif");

        $spreadsheet->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        $log->info("=== BERHASIL BUAT TEMPLATE IMPORT DIVISI ===");

        return $isiFile;
    }

    public function getPreviewImportDivisi(string $pathFile): array
    {
        $log = AppLogger::getLogger('IMPORT-DIVISI-PREVIEW');

        try {
            $log->info("<=== MULAI PROSES PEMERIKSAAN FILE IMPORT DIVISI =====>");

            $hasilBaca = $this->readBarisExcelDivisi($pathFile);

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

            if (count($daftarBaris) > self::BATAS_BARIS) {
                $log->warning('Jumlah baris melebihi batas: ' . count($daftarBaris));

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS . ' baris per file'];
            }

            $hasilValidasi = $this->validasiBarisDivisi($daftarBaris);

            $barisTampil = array_map(fn($baris) => [
                'baris'           => $baris['baris'],
                'nama_perusahaan' => $baris['nama_perusahaan'],
                'kode'            => $baris['kode'],
                'nama_divisi'     => $baris['nama_divisi'],
                'kode_induk'      => $baris['kode_induk'],
                'keterangan'      => $baris['keterangan'],
                'valid'           => $baris['valid'],
                'pesan'           => $baris['pesan'],
            ], $hasilValidasi);

            $jumlahValid = count(array_filter($barisTampil, fn($baris) => $baris['valid']));

            $log->info("=== SELESAI PEMERIKSAAN FILE IMPORT DIVISI: " . $jumlahValid . " valid, " . (count($barisTampil) - $jumlahValid) . " bermasalah ===");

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
            $log->error('PEMERIKSAAN FILE IMPORT DIVISI GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'File tidak dapat dibaca. Pastikan file berformat .xlsx dan sesuai template',
            ];
        }
    }

    public function createImportDivisi(string $pathFile, string $userName): array
    {
        $log = AppLogger::getLogger('IMPORT-DIVISI-SIMPAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES SIMPAN IMPORT DIVISI OLEH " . $userName . " =====>");

            $hasilBaca = $this->readBarisExcelDivisi($pathFile);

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

            if (count($daftarBaris) > self::BATAS_BARIS) {
                DB::rollBack();
                $log->warning('Jumlah baris melebihi batas (' . count($daftarBaris) . '), proses dibatalkan');

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS . ' baris per file'];
            }

            $hasilValidasi = $this->validasiBarisDivisi($daftarBaris);

            $adaBarisBermasalah = count(array_filter($hasilValidasi, fn($baris) => !$baris['valid'])) > 0;

            if ($adaBarisBermasalah) {
                DB::rollBack();
                $log->warning('Masih ada baris bermasalah, tidak ada data yang disimpan');

                return ['status' => false, 'code' => 422, 'message' => 'Masih ada baris yang bermasalah. Tidak ada data yang diimport'];
            }

            $jenisDibuat = MasterJenisRiwayatDivisi::whereRaw('LOWER(kode) = ?', ['dibuat'])
                ->where('status', 'AKTIF')
                ->first();

            if (!$jenisDibuat) {
                throw new \RuntimeException('Jenis riwayat "DIBUAT" belum tersedia. Jalankan seeder JenisRiwayatDivisiSeeder');
            }

            $perusahaanPerKd = MasterPerusahaan::whereIn('kd_perusahaan', array_column($hasilValidasi, 'kd_perusahaan'))
                ->get(['kd_perusahaan', 'nama'])
                ->keyBy('kd_perusahaan');

            $barisBerurutan = $this->urutkanIndukDivisiDahulu($hasilValidasi);
            $log->info("berhasil urutkan baris, induk disimpan lebih dulu dari anaknya");

            $nomorDivisi  = $this->generateKdDivisiAwal();
            $nomorRiwayat = $this->generateKdRiwayatDivisiAwal();
            $log->info("berhasil buat code PK divisi dan riwayat divisi");

            $kdPerKunci = [];

            foreach ($barisBerurutan as $baris) {
                $kdDivisi = $this->formatKd('DIV-', $nomorDivisi++);

                $kdInduk = $baris['kd_induk_lama'];

                if ($baris['kunci_induk_file'] !== null) {
                    $kdInduk = $kdPerKunci[$baris['kunci_induk_file']];
                }

                $kdPerKunci[$baris['kunci']] = $kdDivisi;

                $dataDivisi = [
                    'kd_divisi'     => $kdDivisi,
                    'kd_perusahaan' => $baris['kd_perusahaan'],
                    'kd_induk'      => $kdInduk,
                    'kode'          => $baris['kode'],
                    'nama_divisi'   => $baris['nama_divisi'],
                    'keterangan'    => $baris['keterangan'] === '' ? null : $baris['keterangan'],
                    'status'        => 'AKTIF',
                ] + $this->auditFieldsBaru($userName) + $this->deviceFields();

                MasterDivisi::create($dataDivisi);

                $this->createRiwayatDibuatDivisi(
                    $this->formatKd('RWD-', $nomorRiwayat++),
                    $kdDivisi,
                    $jenisDibuat->kd_jenis_riwayat,
                    [
                        'kode'            => $dataDivisi['kode'],
                        'nama_divisi'     => $dataDivisi['nama_divisi'],
                        'keterangan'      => $dataDivisi['keterangan'],
                        'kd_perusahaan'   => $dataDivisi['kd_perusahaan'],
                        'kd_induk'        => $dataDivisi['kd_induk'],
                        'nama_perusahaan' => $perusahaanPerKd[$baris['kd_perusahaan']]->nama ?? null,
                    ],
                    $userName,
                );
            }

            DB::commit();

            $log->info("=== BERHASIL SIMPAN IMPORT DIVISI: " . count($barisBerurutan) . " divisi beserta riwayatnya ===");

            return [
                'status'  => true,
                'message' => count($barisBerurutan) . ' divisi berhasil diimport',
                'data'    => ['jumlah' => count($barisBerurutan)],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('SIMPAN IMPORT DIVISI GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengimport divisi. Tidak ada data yang tersimpan',
            ];
        }
    }
}
