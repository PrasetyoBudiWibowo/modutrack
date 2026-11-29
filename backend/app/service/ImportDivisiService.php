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

class ImportDivisiService
{
    use GeneratesAuditData;

    private const NAMA_SHEET_DATA_DIVISI = 'DIVISI';
    private const BATAS_BARIS_DIVISI     = 1000;

    private const KOLOM_TEMPLATE_DIVISI = [
        'NAMA_PERUSAHAAN',
        'NAMA_DIVISI',
        'NAMA_INDUK',
        'KETERANGAN',
    ];

    private const KATA_DIABAIKAN_KODE_DIVISI = ['DAN', 'DI', 'KE', 'DARI', 'UNTUK', 'YANG', 'THE', 'AND', 'OF'];

    private function generateNomorAwalDivisi(): int
    {
        $prefix = 'DIV-' . now()->format('Ym') . '-';

        $terakhir = MasterDivisi::where('kd_divisi', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_divisi', 'DESC')
            ->first();

        $nomorTerakhir = $terakhir ? intval(substr($terakhir->kd_divisi, -4)) + 1 : 0;

        return $nomorTerakhir;
    }

    private function generateNomorAwalRiwayatDivisi(): int
    {
        $prefix = 'RWD-' . now()->format('Ym') . '-';

        $terakhir = RiwayatDivisi::where('kd_riwayat_divisi', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_riwayat_divisi', 'DESC')
            ->first();

        $nomorTerakhir = $terakhir ? intval(substr($terakhir->kd_riwayat_divisi, -4)) + 1 : 0;

        return $nomorTerakhir;
    }

    private function formatKdDivisi(string $awalan, int $nomor): string
    {
        $kd = $awalan . now()->format('Ym') . '-' . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);

        return $kd;
    }

    private function bersihkanTeksDivisi($nilai): string
    {
        $teks = trim(strip_tags((string) $nilai));

        return $teks;
    }

    private function normalisasiNamaDivisi($nilai): string
    {
        $nama = mb_strtoupper(preg_replace('/\s+/', ' ', $this->bersihkanTeksDivisi($nilai)));

        return $nama;
    }

    private function buatKunciNamaDivisi(string $kdPerusahaan, string $nama): string
    {
        $kunci = $kdPerusahaan . '|' . $nama;

        return $kunci;
    }

    // Kode dibuat otomatis dari nama (singkatan huruf depan), dibuat unik di dalam satu perusahaan
    private function buatKodeDariNamaDivisi(string $namaDivisi, array &$kodeTerpakai): string
    {
        $daftarKata = array_values(array_filter(
            preg_split('/[^A-Z0-9]+/', mb_strtoupper($namaDivisi)),
            fn($kata) => $kata !== '' && !in_array($kata, self::KATA_DIABAIKAN_KODE_DIVISI, true)
        ));

        if (count($daftarKata) === 0) {
            $kodeDasar = 'DIV';
        } elseif (count($daftarKata) === 1) {
            $kodeDasar = substr($daftarKata[0], 0, 5);
        } else {
            $kodeDasar = implode('', array_map(fn($kata) => substr($kata, 0, 1), array_slice($daftarKata, 0, 5)));
        }

        $kode  = $kodeDasar;
        $nomor = 2;

        while (isset($kodeTerpakai[strtolower($kode)])) {
            $kode = $kodeDasar . '-' . $nomor++;
        }

        $kodeTerpakai[strtolower($kode)] = true;

        return $kode;
    }

    private function readBarisExcelDivisi(string $pathFile): array
    {
        $spreadsheet = IOFactory::load($pathFile);
        $sheetData   = $spreadsheet->getSheetByName(self::NAMA_SHEET_DATA_DIVISI) ?? $spreadsheet->getSheet(0);
        $semuaBaris  = $sheetData->toArray(null, true, false, false);

        $judulFile = array_map(
            fn($judul) => strtoupper($this->bersihkanTeksDivisi($judul)),
            array_slice($semuaBaris[0] ?? [], 0, count(self::KOLOM_TEMPLATE_DIVISI))
        );

        if ($judulFile !== self::KOLOM_TEMPLATE_DIVISI) {
            return ['format_valid' => false, 'rows' => []];
        }

        $daftarBaris = [];

        foreach (array_slice($semuaBaris, 1, null, true) as $indeks => $sel) {
            $baris = [
                'baris'           => $indeks + 1,
                'nama_perusahaan' => $this->normalisasiNamaDivisi($sel[0] ?? ''),
                'nama_divisi'     => $this->normalisasiNamaDivisi($sel[1] ?? ''),
                'nama_induk'      => $this->normalisasiNamaDivisi($sel[2] ?? ''),
                'keterangan'      => mb_strtoupper($this->bersihkanTeksDivisi($sel[3] ?? '')),
            ];

            $barisKosong = $baris['nama_perusahaan'] === ''
                && $baris['nama_divisi'] === ''
                && $baris['nama_induk'] === ''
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

        $perusahaanPerNama = $daftarPerusahaanAktif->groupBy(fn($perusahaan) => $this->normalisasiNamaDivisi($perusahaan->nama));

        $divisiLama = MasterDivisi::whereIn('kd_perusahaan', $daftarPerusahaanAktif->pluck('kd_perusahaan'))
            ->get(['kd_divisi', 'kd_perusahaan', 'kd_induk', 'nama_divisi', 'status']);

        $divisiLamaPerNama = $divisiLama->groupBy(fn($divisi) => $this->buatKunciNamaDivisi($divisi->kd_perusahaan, $this->normalisasiNamaDivisi($divisi->nama_divisi)));

        $kunciNamaLama = [];

        foreach ($divisiLama as $divisi) {
            $kunciNama = $divisi->kd_perusahaan . '|' . ($divisi->kd_induk ?? '') . '|' . $this->normalisasiNamaDivisi($divisi->nama_divisi);
            $kunciNamaLama[$kunciNama] = true;
        }

        // Tahap 1: validasi per baris (perusahaan, nama, keterangan)
        foreach ($daftarBaris as $indeks => $baris) {
            $pesan = [];

            $daftarBaris[$indeks]['kd_perusahaan'] = null;
            $daftarBaris[$indeks]['indeks_induk']  = null;
            $daftarBaris[$indeks]['kd_induk_lama'] = null;

            $kandidatPerusahaan = $baris['nama_perusahaan'] === '' ? collect() : $perusahaanPerNama->get($baris['nama_perusahaan'], collect());
            $perusahaan         = $kandidatPerusahaan->count() === 1 ? $kandidatPerusahaan->first() : null;

            if ($baris['nama_perusahaan'] === '') {
                $pesan[] = 'Nama perusahaan kosong';
            } elseif ($kandidatPerusahaan->count() === 0) {
                $pesan[] = 'Nama perusahaan tidak ditemukan atau tidak aktif';
            } elseif ($kandidatPerusahaan->count() > 1) {
                $pesan[] = 'Nama perusahaan dipakai lebih dari satu unit, hubungi admin untuk memastikan unit yang dimaksud';
            }

            if ($baris['nama_divisi'] === '') {
                $pesan[] = 'Nama divisi kosong';
            } elseif (mb_strlen($baris['nama_divisi']) > 150) {
                $pesan[] = 'Nama divisi maksimal 150 karakter';
            }

            if (mb_strlen($baris['keterangan']) > 500) {
                $pesan[] = 'Keterangan maksimal 500 karakter';
            }

            if ($perusahaan) {
                $daftarBaris[$indeks]['kd_perusahaan'] = $perusahaan->kd_perusahaan;
            }

            $daftarBaris[$indeks]['pesan'] = $pesan;
        }

        // Tahap 2: cari induk berdasarkan nama (bisa berasal dari file atau dari data yang sudah ada)
        $indeksPerNama = [];

        foreach ($daftarBaris as $indeks => $baris) {
            if ($baris['kd_perusahaan'] && $baris['nama_divisi'] !== '') {
                $indeksPerNama[$this->buatKunciNamaDivisi($baris['kd_perusahaan'], $baris['nama_divisi'])][] = $indeks;
            }
        }

        foreach ($daftarBaris as $indeks => $baris) {
            if ($baris['nama_induk'] === '' || !$baris['kd_perusahaan']) {
                continue;
            }

            $kunciInduk = $this->buatKunciNamaDivisi($baris['kd_perusahaan'], $baris['nama_induk']);

            // kandidat dari file (selain baris ini sendiri) dan dari data lama
            $kandidatFile = array_values(array_filter($indeksPerNama[$kunciInduk] ?? [], fn($indeksKandidat) => $indeksKandidat !== $indeks));
            $kandidatLama = $divisiLamaPerNama->get($kunciInduk, collect());

            $kandidatLamaAktif = $kandidatLama->where('status', 'AKTIF');
            $jumlahKandidat    = count($kandidatFile) + $kandidatLamaAktif->count();

            if ($jumlahKandidat === 0 && $kandidatLama->count() > 0) {
                $daftarBaris[$indeks]['pesan'][] = 'Induk "' . $baris['nama_induk'] . '" tidak aktif';
            } elseif ($jumlahKandidat === 0) {
                $daftarBaris[$indeks]['pesan'][] = 'Induk "' . $baris['nama_induk'] . '" tidak ditemukan di perusahaan ini';
            } elseif ($jumlahKandidat > 1) {
                $daftarBaris[$indeks]['pesan'][] = 'Nama induk "' . $baris['nama_induk'] . '" ada lebih dari satu di perusahaan ini, sehingga induknya tidak jelas';
            } elseif (count($kandidatFile) === 1) {
                $daftarBaris[$indeks]['indeks_induk'] = $kandidatFile[0];
            } else {
                $daftarBaris[$indeks]['kd_induk_lama'] = $kandidatLamaAktif->first()->kd_divisi;
            }
        }

        // Tahap 3: deteksi induk melingkar di dalam file
        foreach ($daftarBaris as $indeks => $baris) {
            $sudahDilewati = [];
            $indeksSaatIni = $indeks;

            while ($indeksSaatIni !== null) {
                if (isset($sudahDilewati[$indeksSaatIni])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Induk saling berputar (melingkar)';
                    break;
                }

                $sudahDilewati[$indeksSaatIni] = true;
                $indeksSaatIni = $daftarBaris[$indeksSaatIni]['indeks_induk'];
            }
        }

        // Tahap 4: nama tidak boleh kembar di perusahaan dan induk yang sama
        $kunciNamaDiFile = [];

        foreach ($daftarBaris as $indeks => $baris) {
            if (!$baris['kd_perusahaan'] || $baris['nama_divisi'] === '') {
                continue;
            }

            $identitasInduk = $baris['indeks_induk'] !== null ? 'f' . $baris['indeks_induk'] : ($baris['kd_induk_lama'] ?? '');
            $kunciNama      = $baris['kd_perusahaan'] . '|' . $identitasInduk . '|' . $baris['nama_divisi'];

            // data lama hanya bisa bentrok jika induknya juga data lama (atau tidak punya induk)
            $bentrokDataLama = $baris['indeks_induk'] === null && isset($kunciNamaLama[$kunciNama]);

            if ($bentrokDataLama) {
                $daftarBaris[$indeks]['pesan'][] = 'Nama divisi sudah ada di perusahaan dan induk yang sama';
            } elseif (isset($kunciNamaDiFile[$kunciNama])) {
                $daftarBaris[$indeks]['pesan'][] = 'Nama divisi kembar dengan baris ' . $kunciNamaDiFile[$kunciNama] . ' di perusahaan dan induk yang sama';
            } else {
                $kunciNamaDiFile[$kunciNama] = $baris['baris'];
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

    // Mengembalikan daftar indeks baris, induk selalu lebih dulu dari anaknya
    private function urutkanIndukDivisiDahulu(array $daftarBaris): array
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
                throw new \RuntimeException('Urutan induk divisi tidak dapat ditentukan');
            }

            $sisa = $masihTersisa;
        }

        return $urutan;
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

        $sheetData->getStyle('A1:D1')->getFont()->setBold(true);
        $sheetData->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheetData->getStyle('A2:D' . (self::BATAS_BARIS_DIVISI + 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheetData->freezePane('A2');

        foreach (['A' => 40, 'B' => 40, 'C' => 40, 'D' => 40] as $kolom => $lebar) {
            $sheetData->getColumnDimension($kolom)->setWidth($lebar);
        }

        // Sheet 2: petunjuk
        $sheetPetunjuk = $spreadsheet->createSheet();
        $sheetPetunjuk->setTitle('PETUNJUK');

        $barisPetunjuk = [
            ['PETUNJUK PENGISIAN'],
            [''],
            ['NAMA_PERUSAHAAN', 'Wajib. Isi dengan nama perusahaan atau cabang persis seperti di sheet DAFTAR_PERUSAHAAN.'],
            ['NAMA_DIVISI', 'Wajib. Maksimal 150 karakter. Tidak boleh kembar di perusahaan dan induk yang sama.'],
            ['NAMA_INDUK', 'Opsional. Kosongkan untuk divisi tingkat atas. Isi dengan nama divisi induknya (di perusahaan yang sama). Induk boleh berada di baris mana pun di file ini.'],
            ['KETERANGAN', 'Opsional. Maksimal 500 karakter.'],
            [''],
            ['Kode divisi dibuat otomatis oleh sistem dan dapat diubah nanti lewat tombol Ubah.'],
            [''],
            ['Contoh isian'],
            ['PT CONTOH MAKMUR', 'KEUANGAN', '', 'DIVISI KEUANGAN'],
            ['PT CONTOH MAKMUR', 'AKUNTANSI', 'KEUANGAN', ''],
            [''],
            ['Isi data hanya di sheet DIVISI. Maksimal ' . self::BATAS_BARIS_DIVISI . ' baris per file. Semua huruf akan diubah menjadi huruf besar.'],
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
        $sheetPetunjuk->getStyle('B3:B6')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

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

            if (count($daftarBaris) > self::BATAS_BARIS_DIVISI) {
                $log->warning('Jumlah baris melebihi batas: ' . count($daftarBaris));

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_DIVISI . ' baris per file'];
            }

            $hasilValidasi = $this->validasiBarisDivisi($daftarBaris);

            $barisTampil = array_map(fn($baris) => [
                'baris'           => $baris['baris'],
                'nama_perusahaan' => $baris['nama_perusahaan'],
                'nama_divisi'     => $baris['nama_divisi'],
                'nama_induk'      => $baris['nama_induk'],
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

            if (count($daftarBaris) > self::BATAS_BARIS_DIVISI) {
                DB::rollBack();
                $log->warning('Jumlah baris melebihi batas (' . count($daftarBaris) . '), proses dibatalkan');

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_DIVISI . ' baris per file'];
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

            $urutanIndeks = $this->urutkanIndukDivisiDahulu($hasilValidasi);
            $log->info("berhasil urutkan baris, induk disimpan lebih dulu dari anaknya");

            $nomorDivisi  = $this->generateNomorAwalDivisi();
            $nomorRiwayat = $this->generateNomorAwalRiwayatDivisi();
            $log->info("berhasil buat code PK divisi dan riwayat divisi");

            // kode yang sudah terpakai per perusahaan, agar kode otomatis tidak bentrok
            $kodeTerpakaiPerPerusahaan = [];

            foreach (MasterDivisi::whereIn('kd_perusahaan', array_column($hasilValidasi, 'kd_perusahaan'))->get(['kd_perusahaan', 'kode']) as $divisiLama) {
                $kodeTerpakaiPerPerusahaan[$divisiLama->kd_perusahaan][strtolower($divisiLama->kode)] = true;
            }

            $kdPerIndeks = [];

            foreach ($urutanIndeks as $indeks) {
                $baris    = $hasilValidasi[$indeks];
                $kdDivisi = $this->formatKdDivisi('DIV-', $nomorDivisi++);

                $kdInduk = $baris['kd_induk_lama'];

                if ($baris['indeks_induk'] !== null) {
                    $kdInduk = $kdPerIndeks[$baris['indeks_induk']];
                }

                $kdPerIndeks[$indeks] = $kdDivisi;

                $kodeTerpakaiPerPerusahaan[$baris['kd_perusahaan']] = $kodeTerpakaiPerPerusahaan[$baris['kd_perusahaan']] ?? [];
                $kodeDivisi = $this->buatKodeDariNamaDivisi($baris['nama_divisi'], $kodeTerpakaiPerPerusahaan[$baris['kd_perusahaan']]);

                $dataDivisi = [
                    'kd_divisi'     => $kdDivisi,
                    'kd_perusahaan' => $baris['kd_perusahaan'],
                    'kd_induk'      => $kdInduk,
                    'kode'          => $kodeDivisi,
                    'nama_divisi'   => $baris['nama_divisi'],
                    'keterangan'    => $baris['keterangan'] === '' ? null : $baris['keterangan'],
                    'status'        => 'AKTIF',
                ] + $this->auditFieldsBaru($userName) + $this->deviceFields();

                MasterDivisi::create($dataDivisi);

                $this->createRiwayatDibuatDivisi(
                    $this->formatKdDivisi('RWD-', $nomorRiwayat++),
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

            $log->info("=== BERHASIL SIMPAN IMPORT DIVISI: " . count($urutanIndeks) . " divisi beserta riwayatnya ===");

            return [
                'status'  => true,
                'message' => count($urutanIndeks) . ' divisi berhasil diimport',
                'data'    => ['jumlah' => count($urutanIndeks)],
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
