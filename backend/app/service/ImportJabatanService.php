<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterJabatan;
use App\Models\MasterJenisRiwayatJabatan;
use App\Models\MasterLevelJabatan;
use App\Models\MasterPerusahaan;
use App\Models\RiwayatJabatan;
use App\Service\Concerns\GeneratesAuditData;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportJabatanService
{
    use GeneratesAuditData;

    private const NAMA_SHEET_DATA_JABATAN = 'JABATAN';
    private const BATAS_BARIS_JABATAN     = 1000;

    private const KOLOM_TEMPLATE_JABATAN = [
        'NAMA_PERUSAHAAN',
        'KODE',
        'NAMA_JABATAN',
        'KODE_LEVEL',
        'KODE_ATASAN',
        'KETERANGAN',
    ];

    private function formatKdJabatan(string $awalan, int $nomor): string
    {
        $kd = $awalan . '-' . now()->format('Ym') . '-' . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);

        return $kd;
    }

    // Nomor urut pertama yang masih kosong untuk bulan ini, tabel dikunci agar tidak bentrok
    private function generateNomorAwalJabatan(string $model, string $kolom, string $awalan): int
    {
        $kodeAwal = $this->nextCode($model, $kolom, $awalan);
        $nomor    = intval(substr($kodeAwal, -4));

        return $nomor;
    }

    private function bersihkanTeksJabatan($nilai): string
    {
        $teks = trim(strip_tags((string) $nilai));

        return $teks;
    }

    private function normalisasiTeksJabatan($nilai): string
    {
        $teks = mb_strtoupper(preg_replace('/\s+/', ' ', $this->bersihkanTeksJabatan($nilai)), 'UTF-8');

        return $teks;
    }

    private function buatKunciJabatan(string $kdPerusahaan, string $nilai): string
    {
        $kunci = $kdPerusahaan . '|' . mb_strtolower($nilai);

        return $kunci;
    }

    private function readBarisExcelJabatan(string $pathFile): array
    {
        $spreadsheet = IOFactory::load($pathFile);
        $sheetData   = $spreadsheet->getSheetByName(self::NAMA_SHEET_DATA_JABATAN) ?? $spreadsheet->getSheet(0);
        $semuaBaris  = $sheetData->toArray(null, true, false, false);

        $judulFile = array_map(
            fn($judul) => strtoupper($this->bersihkanTeksJabatan($judul)),
            array_slice($semuaBaris[0] ?? [], 0, count(self::KOLOM_TEMPLATE_JABATAN))
        );

        if ($judulFile !== self::KOLOM_TEMPLATE_JABATAN) {
            return ['format_valid' => false, 'rows' => []];
        }

        $daftarBaris = [];

        foreach (array_slice($semuaBaris, 1, null, true) as $indeks => $sel) {
            $baris = [
                'baris'           => $indeks + 1,
                'nama_perusahaan' => $this->normalisasiTeksJabatan($sel[0] ?? ''),
                'kode'            => $this->normalisasiTeksJabatan($sel[1] ?? ''),
                'nama_jabatan'    => $this->normalisasiTeksJabatan($sel[2] ?? ''),
                'kode_level'      => $this->normalisasiTeksJabatan($sel[3] ?? ''),
                'kode_atasan'     => $this->normalisasiTeksJabatan($sel[4] ?? ''),
                'keterangan'      => $this->normalisasiTeksJabatan($sel[5] ?? ''),
            ];

            $barisKosong = $baris['nama_perusahaan'] === ''
                && $baris['kode'] === ''
                && $baris['nama_jabatan'] === ''
                && $baris['kode_level'] === ''
                && $baris['kode_atasan'] === ''
                && $baris['keterangan'] === '';

            if (!$barisKosong) {
                $daftarBaris[] = $baris;
            }
        }

        return ['format_valid' => true, 'rows' => $daftarBaris];
    }

    // Mengambil data pembanding dari database dalam bentuk array biasa
    private function ambilDataPembanding(): array
    {
        $perusahaanAktif = MasterPerusahaan::where('status', 'AKTIF')
            ->get(['kd_perusahaan', 'nama'])
            ->map(fn($p) => ['kd_perusahaan' => $p->kd_perusahaan, 'nama' => $p->nama])
            ->all();

        $semuaLevel = MasterLevelJabatan::get(['kd_level_jabatan', 'kode', 'nama', 'urutan', 'status'])
            ->map(fn($l) => [
                'kd_level_jabatan' => $l->kd_level_jabatan,
                'kode'             => $l->kode,
                'nama'             => $l->nama,
                'urutan'           => (int) $l->urutan,
                'status'           => $l->status,
            ])
            ->all();

        $jabatanLama = MasterJabatan::with('level:kd_level_jabatan,urutan')
            ->whereIn('kd_perusahaan', array_column($perusahaanAktif, 'kd_perusahaan'))
            ->get(['kd_jabatan', 'kd_perusahaan', 'kd_level_jabatan', 'kode', 'nama_jabatan', 'status'])
            ->map(fn($j) => [
                'kd_jabatan'    => $j->kd_jabatan,
                'kd_perusahaan' => $j->kd_perusahaan,
                'kode'          => $j->kode,
                'nama_jabatan'  => $j->nama_jabatan,
                'status'        => $j->status,
                'urutan_level'  => $j->level ? (int) $j->level->urutan : null,
            ])
            ->all();

        return [$perusahaanAktif, $semuaLevel, $jabatanLama];
    }

    // Murni logika pemeriksaan (tanpa akses database), supaya mudah diuji
    private function validasiBarisJabatan(array $daftarBaris, array $perusahaanAktif, array $semuaLevel, array $jabatanLama): array
    {
        $log = AppLogger::getLogger('IMPORT-JABATAN-VALIDASI');
        $log->info("<=== MULAI PROSES VALIDASI " . count($daftarBaris) . " BARIS IMPORT JABATAN =====>");

        $perusahaanPerNama = [];

        foreach ($perusahaanAktif as $perusahaan) {
            $perusahaanPerNama[$this->normalisasiTeksJabatan($perusahaan['nama'])][] = $perusahaan;
        }

        $levelPerKode = [];

        foreach ($semuaLevel as $level) {
            $levelPerKode[mb_strtolower($level['kode'])] = $level;
        }

        // jabatan lama: yang aktif menentukan keunikan, yang nonaktif hanya untuk pesan "atasan tidak aktif"
        $lamaAktifPerKode  = [];
        $lamaAktifPerNama  = [];
        $lamaNonaktifKode  = [];

        foreach ($jabatanLama as $jabatan) {
            $kunciKode = $this->buatKunciJabatan($jabatan['kd_perusahaan'], $jabatan['kode']);

            if ($jabatan['status'] === 'AKTIF') {
                $lamaAktifPerKode[$kunciKode] = $jabatan;
                $lamaAktifPerNama[$this->buatKunciJabatan($jabatan['kd_perusahaan'], $jabatan['nama_jabatan'])] = true;
            } else {
                $lamaNonaktifKode[$kunciKode] = true;
            }
        }

        // Tahap 1: pemeriksaan isi tiap baris
        foreach ($daftarBaris as $indeks => $baris) {
            $pesan = [];

            $kandidat   = $baris['nama_perusahaan'] === '' ? [] : ($perusahaanPerNama[$baris['nama_perusahaan']] ?? []);
            $perusahaan = count($kandidat) === 1 ? $kandidat[0] : null;

            if ($baris['nama_perusahaan'] === '') {
                $pesan[] = 'Nama perusahaan kosong';
            } elseif (count($kandidat) === 0) {
                $pesan[] = 'Nama perusahaan tidak ditemukan atau tidak aktif';
            } elseif (count($kandidat) > 1) {
                $pesan[] = 'Nama perusahaan dipakai lebih dari satu unit, hubungi admin untuk memastikan unit yang dimaksud';
            }

            if ($baris['kode'] === '') {
                $pesan[] = 'Kode kosong';
            } elseif (mb_strlen($baris['kode']) > 30) {
                $pesan[] = 'Kode maksimal 30 karakter';
            } elseif (!preg_match('/^[A-Z0-9-]+$/', $baris['kode'])) {
                $pesan[] = 'Kode hanya boleh huruf, angka, dan tanda hubung (tanpa spasi)';
            }

            if ($baris['nama_jabatan'] === '') {
                $pesan[] = 'Nama jabatan kosong';
            } elseif (mb_strlen($baris['nama_jabatan']) > 150) {
                $pesan[] = 'Nama jabatan maksimal 150 karakter';
            }

            $level = null;

            if ($baris['kode_level'] === '') {
                $pesan[] = 'Kode level kosong';
            } else {
                $level = $levelPerKode[mb_strtolower($baris['kode_level'])] ?? null;

                if (!$level) {
                    $pesan[] = 'Kode level "' . $baris['kode_level'] . '" tidak ditemukan';
                    $level = null;
                } elseif ($level['status'] !== 'AKTIF') {
                    $pesan[] = 'Level "' . $baris['kode_level'] . '" tidak aktif';
                    $level = null;
                }
            }

            if (mb_strlen($baris['keterangan']) > 500) {
                $pesan[] = 'Keterangan maksimal 500 karakter';
            }

            $daftarBaris[$indeks]['kd_perusahaan']   = $perusahaan['kd_perusahaan'] ?? null;
            $daftarBaris[$indeks]['nama_resmi']      = $perusahaan['nama'] ?? null;
            $daftarBaris[$indeks]['kd_level']        = $level['kd_level_jabatan'] ?? null;
            $daftarBaris[$indeks]['nama_level']      = $level['nama'] ?? null;
            $daftarBaris[$indeks]['urutan_level']    = $level['urutan'] ?? null;
            $daftarBaris[$indeks]['indeks_induk']    = null;
            $daftarBaris[$indeks]['kd_induk_lama']   = null;
            $daftarBaris[$indeks]['nama_induk']      = null;
            $daftarBaris[$indeks]['urutan_induk']    = null;
            $daftarBaris[$indeks]['pesan']           = $pesan;
            $daftarBaris[$indeks]['peringatan']      = [];
        }

        // Tahap 2: kode dan nama hanya boleh unik di antara jabatan aktif per perusahaan
        $kodeDiFile  = [];
        $namaDiFile  = [];
        $indeksPerKode = [];

        foreach ($daftarBaris as $indeks => $baris) {
            if (!$baris['kd_perusahaan']) {
                continue;
            }

            if ($baris['kode'] !== '') {
                $kunciKode = $this->buatKunciJabatan($baris['kd_perusahaan'], $baris['kode']);

                if (isset($lamaAktifPerKode[$kunciKode])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Kode sudah dipakai jabatan aktif lain di perusahaan ini';
                } elseif (isset($kodeDiFile[$kunciKode])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Kode kembar dengan baris ' . $kodeDiFile[$kunciKode];
                } else {
                    $kodeDiFile[$kunciKode]     = $baris['baris'];
                    $indeksPerKode[$kunciKode]  = $indeks;
                }
            }

            if ($baris['nama_jabatan'] !== '') {
                $kunciNama = $this->buatKunciJabatan($baris['kd_perusahaan'], $baris['nama_jabatan']);

                if (isset($lamaAktifPerNama[$kunciNama])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Nama jabatan sudah dipakai jabatan aktif lain di perusahaan ini';
                } elseif (isset($namaDiFile[$kunciNama])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Nama jabatan kembar dengan baris ' . $namaDiFile[$kunciNama];
                } else {
                    $namaDiFile[$kunciNama] = $baris['baris'];
                }
            }
        }

        // Tahap 3: cari atasan berdasarkan kode (dari file ini atau dari jabatan aktif yang sudah ada)
        foreach ($daftarBaris as $indeks => $baris) {
            if ($baris['kode_atasan'] === '' || !$baris['kd_perusahaan']) {
                continue;
            }

            if (mb_strtolower($baris['kode_atasan']) === mb_strtolower($baris['kode'])) {
                $daftarBaris[$indeks]['pesan'][] = 'Atasan tidak boleh jabatan itu sendiri';
                continue;
            }

            $kunciAtasan = $this->buatKunciJabatan($baris['kd_perusahaan'], $baris['kode_atasan']);

            if (isset($indeksPerKode[$kunciAtasan])) {
                $indeksAtasan = $indeksPerKode[$kunciAtasan];

                $daftarBaris[$indeks]['indeks_induk'] = $indeksAtasan;
                $daftarBaris[$indeks]['nama_induk']   = $daftarBaris[$indeksAtasan]['nama_jabatan'];
                $daftarBaris[$indeks]['urutan_induk'] = $daftarBaris[$indeksAtasan]['urutan_level'];
            } elseif (isset($lamaAktifPerKode[$kunciAtasan])) {
                $atasanLama = $lamaAktifPerKode[$kunciAtasan];

                $daftarBaris[$indeks]['kd_induk_lama'] = $atasanLama['kd_jabatan'];
                $daftarBaris[$indeks]['nama_induk']    = $atasanLama['nama_jabatan'];
                $daftarBaris[$indeks]['urutan_induk']  = $atasanLama['urutan_level'];
            } elseif (isset($lamaNonaktifKode[$kunciAtasan])) {
                $daftarBaris[$indeks]['pesan'][] = 'Atasan dengan kode "' . $baris['kode_atasan'] . '" tidak aktif';
            } else {
                $daftarBaris[$indeks]['pesan'][] = 'Atasan dengan kode "' . $baris['kode_atasan'] . '" tidak ditemukan di perusahaan ini';
            }
        }

        // Tahap 4: atasan tidak boleh saling berputar di dalam file
        foreach ($daftarBaris as $indeks => $baris) {
            $sudahDilewati = [];
            $indeksSaatIni = $indeks;

            while ($indeksSaatIni !== null) {
                if (isset($sudahDilewati[$indeksSaatIni])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Atasan saling berputar (melingkar)';
                    break;
                }

                $sudahDilewati[$indeksSaatIni] = true;
                $indeksSaatIni = $daftarBaris[$indeksSaatIni]['indeks_induk'];
            }
        }

        // Tahap 5: peringatan level (tidak memblokir). Urutan 1 = tertinggi, jadi atasan berangka lebih besar berarti lebih rendah
        foreach ($daftarBaris as $indeks => $baris) {
            if ($baris['urutan_level'] !== null && $baris['urutan_induk'] !== null && $baris['urutan_induk'] > $baris['urutan_level']) {
                $daftarBaris[$indeks]['peringatan'][] = 'Level atasan lebih rendah dari jabatan ini (urutan ' . $baris['urutan_induk'] . ' dibanding ' . $baris['urutan_level'] . ')';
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

    private function validasiDariDatabaseJabatan(array $daftarBaris): array
    {
        [$perusahaanAktif, $semuaLevel, $jabatanLama] = $this->ambilDataPembanding();

        $hasil = $this->validasiBarisJabatan($daftarBaris, $perusahaanAktif, $semuaLevel, $jabatanLama);

        return $hasil;
    }

    // Mengembalikan daftar indeks baris, atasan selalu lebih dulu dari bawahannya
    private function urutkanAtasanDahuluJabatan(array $daftarBaris): array
    {
        $urutan       = [];
        $sudahSelesai = [];
        $sisa         = array_keys($daftarBaris);

        while (!empty($sisa)) {
            $masihTersisa = [];

            foreach ($sisa as $indeks) {
                $indeksInduk = $daftarBaris[$indeks]['indeks_induk'];
                $indukSiap   = $indeksInduk === null || isset($sudahSelesai[$indeksInduk]);

                if ($indukSiap) {
                    $urutan[]              = $indeks;
                    $sudahSelesai[$indeks] = true;
                } else {
                    $masihTersisa[] = $indeks;
                }
            }

            if (count($masihTersisa) === count($sisa)) {
                throw new \RuntimeException('Urutan atasan jabatan tidak dapat ditentukan');
            }

            $sisa = $masihTersisa;
        }

        return $urutan;
    }

    public function getTemplateImportJabatan(): string
    {
        $log = AppLogger::getLogger('IMPORT-JABATAN-TEMPLATE');
        $log->info("<=== MULAI PROSES BUAT TEMPLATE IMPORT JABATAN =====>");

        $spreadsheet = new Spreadsheet();

        // Sheet 1: tempat mengisi data
        $sheetData = $spreadsheet->getActiveSheet();
        $sheetData->setTitle(self::NAMA_SHEET_DATA_JABATAN);

        foreach (self::KOLOM_TEMPLATE_JABATAN as $indeks => $judul) {
            $sheetData->setCellValue([$indeks + 1, 1], $judul);
        }

        $sheetData->getStyle('A1:F1')->getFont()->setBold(true);
        $sheetData->getStyle('A1:F1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheetData->getStyle('A2:F' . (self::BATAS_BARIS_JABATAN + 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheetData->freezePane('A2');

        foreach (['A' => 40, 'B' => 18, 'C' => 40, 'D' => 14, 'E' => 18, 'F' => 40] as $kolom => $lebar) {
            $sheetData->getColumnDimension($kolom)->setWidth($lebar);
        }

        // Sheet 2: petunjuk
        $sheetPetunjuk = $spreadsheet->createSheet();
        $sheetPetunjuk->setTitle('PETUNJUK');

        $barisPetunjuk = [
            ['PETUNJUK PENGISIAN'],
            [''],
            ['NAMA_PERUSAHAAN', 'Wajib. Isi dengan nama perusahaan atau cabang persis seperti di sheet DAFTAR_PERUSAHAAN.'],
            ['KODE', 'Wajib. Maksimal 30 karakter, hanya huruf, angka, dan tanda hubung (tanpa spasi). Tidak boleh sama dengan jabatan aktif lain di perusahaan yang sama.'],
            ['NAMA_JABATAN', 'Wajib. Maksimal 150 karakter. Tidak boleh sama dengan jabatan aktif lain di perusahaan yang sama.'],
            ['KODE_LEVEL', 'Wajib. Isi dengan kode level persis seperti di sheet DAFTAR_LEVEL.'],
            ['KODE_ATASAN', 'Opsional. Kosongkan untuk jabatan tingkat atas. Isi dengan KODE jabatan atasannya (di perusahaan yang sama). Atasan boleh berada di baris mana pun di file ini, atau jabatan aktif yang sudah ada di sistem.'],
            ['KETERANGAN', 'Opsional. Maksimal 500 karakter.'],
            [''],
            ['Contoh isian'],
            ['PT CONTOH MAKMUR', 'DIR', 'DIREKTUR', 'DIR', '', 'PIMPINAN TERTINGGI'],
            ['PT CONTOH MAKMUR', 'MGR-PRD', 'MANAJER PRODUKSI', 'MGR', 'DIR', ''],
            ['PT CONTOH MAKMUR', 'SPV-PRD', 'SUPERVISOR PRODUKSI', 'SPV', 'MGR-PRD', ''],
            [''],
            ['Isi data hanya di sheet ' . self::NAMA_SHEET_DATA_JABATAN . '. Maksimal ' . self::BATAS_BARIS_JABATAN . ' baris per file. Semua huruf akan diubah menjadi huruf besar.'],
            ['Perusahaan pemilik jabatan tidak dapat diganti setelah diimport. Jika ada satu saja baris yang bermasalah, tidak ada data yang diimport.'],
            ['Jika level atasan lebih rendah dari jabatannya, hanya muncul peringatan di pemeriksaan dan data tetap bisa diimport.'],
        ];

        foreach ($barisPetunjuk as $indeks => $nilaiBaris) {
            foreach ($nilaiBaris as $urutan => $nilai) {
                $sheetPetunjuk->setCellValue([$urutan + 1, $indeks + 1], $nilai);
            }
        }

        $sheetPetunjuk->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheetPetunjuk->getStyle('A10')->getFont()->setBold(true);
        $sheetPetunjuk->getColumnDimension('A')->setWidth(24);
        $sheetPetunjuk->getColumnDimension('B')->setWidth(110);
        $sheetPetunjuk->getStyle('B3:B8')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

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

        // Sheet 4: daftar level aktif
        $sheetLevel = $spreadsheet->createSheet();
        $sheetLevel->setTitle('DAFTAR_LEVEL');
        $sheetLevel->setCellValue('A1', 'KODE_LEVEL');
        $sheetLevel->setCellValue('B1', 'NAMA LEVEL (INFO)');
        $sheetLevel->setCellValue('C1', 'URUTAN (INFO)');
        $sheetLevel->getStyle('A1:C1')->getFont()->setBold(true);
        $sheetLevel->getColumnDimension('A')->setWidth(20);
        $sheetLevel->getColumnDimension('B')->setWidth(40);
        $sheetLevel->getColumnDimension('C')->setWidth(16);

        $daftarLevel = MasterLevelJabatan::where('status', 'AKTIF')
            ->orderBy('urutan', 'ASC')
            ->orderBy('nama', 'ASC')
            ->get(['kode', 'nama', 'urutan']);

        foreach ($daftarLevel as $indeks => $level) {
            $sheetLevel->setCellValue([1, $indeks + 2], $level->kode);
            $sheetLevel->setCellValue([2, $indeks + 2], $level->nama);
            $sheetLevel->setCellValue([3, $indeks + 2], $level->urutan);
        }

        $log->info("berhasil isi sheet DAFTAR_LEVEL: " . $daftarLevel->count() . " level aktif");

        $spreadsheet->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        $log->info("=== BERHASIL BUAT TEMPLATE IMPORT JABATAN ===");

        return $isiFile;
    }

    public function getPreviewImportJabatan(string $pathFile): array
    {
        $log = AppLogger::getLogger('IMPORT-JABATAN-PREVIEW');

        try {
            $log->info("<=== MULAI PROSES PEMERIKSAAN FILE IMPORT JABATAN =====>");

            $hasilBaca = $this->readBarisExcelJabatan($pathFile);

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

            if (count($daftarBaris) > self::BATAS_BARIS_JABATAN) {
                $log->warning('Jumlah baris melebihi batas: ' . count($daftarBaris));

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_JABATAN . ' baris per file'];
            }

            $hasilValidasi = $this->validasiDariDatabaseJabatan($daftarBaris);

            $barisTampil = array_map(fn($baris) => [
                'baris'           => $baris['baris'],
                'nama_perusahaan' => $baris['nama_perusahaan'],
                'kode'            => $baris['kode'],
                'nama_jabatan'    => $baris['nama_jabatan'],
                'kode_level'      => $baris['kode_level'],
                'kode_atasan'     => $baris['kode_atasan'],
                'keterangan'      => $baris['keterangan'],
                'valid'           => $baris['valid'],
                'pesan'           => $baris['pesan'],
                'peringatan'      => $baris['peringatan'],
            ], $hasilValidasi);

            $jumlahValid = count(array_filter($barisTampil, fn($baris) => $baris['valid']));

            $log->info("=== SELESAI PEMERIKSAAN FILE IMPORT JABATAN: " . $jumlahValid . " valid, " . (count($barisTampil) - $jumlahValid) . " bermasalah ===");

            return [
                'status' => true,
                'data'   => [
                    'total'      => count($barisTampil),
                    'valid'      => $jumlahValid,
                    'invalid'    => count($barisTampil) - $jumlahValid,
                    'peringatan' => count(array_filter($barisTampil, fn($baris) => count($baris['peringatan']) > 0)),
                    'rows'       => $barisTampil,
                ],
            ];
        } catch (\Throwable $e) {
            $log->error('PEMERIKSAAN FILE IMPORT JABATAN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'File tidak dapat dibaca. Pastikan file berformat .xlsx dan sesuai template',
            ];
        }
    }

    public function createImportJabatan(string $pathFile, string $userName): array
    {
        $log = AppLogger::getLogger('IMPORT-JABATAN-SIMPAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES SIMPAN IMPORT JABATAN OLEH " . $userName . " =====>");

            $hasilBaca = $this->readBarisExcelJabatan($pathFile);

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

            if (count($daftarBaris) > self::BATAS_BARIS_JABATAN) {
                DB::rollBack();
                $log->warning('Jumlah baris melebihi batas (' . count($daftarBaris) . '), proses dibatalkan');

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_JABATAN . ' baris per file'];
            }

            $hasilValidasi = $this->validasiDariDatabaseJabatan($daftarBaris);

            $adaBarisBermasalah = count(array_filter($hasilValidasi, fn($baris) => !$baris['valid'])) > 0;

            if ($adaBarisBermasalah) {
                DB::rollBack();
                $log->warning('Masih ada baris bermasalah, tidak ada data yang disimpan');

                return ['status' => false, 'code' => 422, 'message' => 'Masih ada baris yang bermasalah. Tidak ada data yang diimport'];
            }

            $jenisDibuat = MasterJenisRiwayatJabatan::whereRaw('LOWER(kode) = ?', ['dibuat'])
                ->where('status', 'AKTIF')
                ->first();

            if (!$jenisDibuat) {
                throw new \RuntimeException('Jenis riwayat "DIBUAT" belum tersedia. Jalankan seeder JenisRiwayatJabatanSeeder');
            }

            $urutanIndeks = $this->urutkanAtasanDahuluJabatan($hasilValidasi);
            $log->info("berhasil urutkan baris, atasan disimpan lebih dulu dari bawahannya");

            $nomorJabatan = $this->generateNomorAwalJabatan(MasterJabatan::class, 'kd_jabatan', 'JBT');
            $nomorRiwayat = $this->generateNomorAwalJabatan(RiwayatJabatan::class, 'kd_riwayat_jabatan', 'RWJB');
            $log->info("berhasil buat code PK jabatan dan riwayat jabatan");

            $kdPerIndeks = [];

            foreach ($urutanIndeks as $indeks) {
                $baris     = $hasilValidasi[$indeks];
                $kdJabatan = $this->formatKdJabatan('JBT', $nomorJabatan++);

                $kdInduk = $baris['kd_induk_lama'];

                if ($baris['indeks_induk'] !== null) {
                    $kdInduk = $kdPerIndeks[$baris['indeks_induk']];
                }

                $kdPerIndeks[$indeks] = $kdJabatan;

                $dataJabatan = [
                    'kd_jabatan'       => $kdJabatan,
                    'kd_perusahaan'    => $baris['kd_perusahaan'],
                    'kd_level_jabatan' => $baris['kd_level'],
                    'kd_induk'         => $kdInduk,
                    'kode'             => $baris['kode'],
                    'nama_jabatan'     => $baris['nama_jabatan'],
                    'keterangan'       => $baris['keterangan'] === '' ? null : $baris['keterangan'],
                    'status'           => 'AKTIF',
                ] + $this->auditFieldsBaru($userName) + $this->deviceFields();

                MasterJabatan::create($dataJabatan);

                RiwayatJabatan::create([
                    'kd_riwayat_jabatan' => $this->formatKdJabatan('RWJB', $nomorRiwayat++),
                    'kd_jabatan'         => $kdJabatan,
                    'kd_jenis_riwayat'   => $jenisDibuat->kd_jenis_riwayat,
                    'nama_lama'          => null,
                    'nama_baru'          => [
                        'kode'             => $dataJabatan['kode'],
                        'nama_jabatan'     => $dataJabatan['nama_jabatan'],
                        'keterangan'       => $dataJabatan['keterangan'],
                        'kd_perusahaan'    => $dataJabatan['kd_perusahaan'],
                        'nama_perusahaan'  => $baris['nama_resmi'],
                        'kd_level_jabatan' => $dataJabatan['kd_level_jabatan'],
                        'nama_level'       => $baris['nama_level'],
                        'kd_induk'         => $kdInduk,
                        'nama_induk'       => $baris['nama_induk'],
                    ],
                    'tgl_berlaku'        => now()->toDateString(),
                    'alasan'             => 'Import dari Excel',
                ] + $this->auditFieldsBaru($userName) + $this->deviceFields());
            }

            DB::commit();

            $log->info("=== BERHASIL SIMPAN IMPORT JABATAN: " . count($urutanIndeks) . " jabatan beserta riwayatnya ===");

            return [
                'status'  => true,
                'message' => count($urutanIndeks) . ' jabatan berhasil diimport',
                'data'    => ['jumlah' => count($urutanIndeks)],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('SIMPAN IMPORT JABATAN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengimport jabatan. Tidak ada data yang tersimpan',
            ];
        }
    }
}
