<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterDepartemen;
use App\Models\MasterDivisi;
use App\Models\MasterJenisRiwayatDepartemen;
use App\Models\MasterPerusahaan;
use App\Models\RiwayatDepartemen;
use App\Service\Concerns\GeneratesAuditData;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportDepartemenService
{
    use GeneratesAuditData;

    private const NAMA_SHEET_DATA_DEPARTEMEN = 'DEPARTEMEN';
    private const BATAS_BARIS_DEPARTEMEN     = 1000;

    private const KOLOM_TEMPLATE_DEPARTEMEN = [
        'NAMA_PERUSAHAAN',
        'NAMA_DIVISI',
        'NAMA_DEPARTEMEN',
        'NAMA_INDUK',
        'KETERANGAN',
    ];

    private const KATA_DIABAIKAN_KODE_DEPARTEMEN = ['DAN', 'DI', 'KE', 'DARI', 'UNTUK', 'YANG', 'THE', 'AND', 'OF'];

    private function generateNomorAwalDepartemen(): int
    {
        $prefix = 'DEP-' . now()->format('Ym') . '-';

        $terakhir = MasterDepartemen::where('kd_departemen', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_departemen', 'DESC')
            ->first();

        $nomorTerakhir = $terakhir ? intval(substr($terakhir->kd_departemen, -4)) + 1 : 0;

        return $nomorTerakhir;
    }

    private function generateNomorAwalRiwayatDepartemen(): int
    {
        $prefix = 'RWDEP-' . now()->format('Ym') . '-';

        $terakhir = RiwayatDepartemen::where('kd_riwayat_departemen', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('kd_riwayat_departemen', 'DESC')
            ->first();

        $nomorTerakhir = $terakhir ? intval(substr($terakhir->kd_riwayat_departemen, -4)) + 1 : 0;

        return $nomorTerakhir;
    }

    private function formatKdDepartemen(string $awalan, int $nomor): string
    {
        $kd = $awalan . now()->format('Ym') . '-' . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);

        return $kd;
    }

    private function bersihkanTeksDepartemen($nilai): string
    {
        $teks = trim(strip_tags((string) $nilai));

        return $teks;
    }

    private function normalisasiNamaDepartemen($nilai): string
    {
        $nama = mb_strtoupper(preg_replace('/\s+/', ' ', $this->bersihkanTeksDepartemen($nilai)));

        return $nama;
    }

    private function buatKunciNamaDepartemen(string $kdPerusahaan, string $nama): string
    {
        $kunci = $kdPerusahaan . '|' . $nama;

        return $kunci;
    }

    // Kode dibuat otomatis dari nama (singkatan huruf depan), dibuat unik di dalam satu perusahaan
    private function buatKodeDariNamaDepartemen(string $namaDepartemen, array &$kodeTerpakai): string
    {
        $daftarKata = array_values(array_filter(
            preg_split('/[^A-Z0-9]+/', mb_strtoupper($namaDepartemen)),
            fn($kata) => $kata !== '' && !in_array($kata, self::KATA_DIABAIKAN_KODE_DEPARTEMEN, true)
        ));

        if (count($daftarKata) === 0) {
            $kodeDasar = 'DEP';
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

    private function readBarisExcelDepartemen(string $pathFile): array
    {
        $spreadsheet = IOFactory::load($pathFile);
        $sheetData   = $spreadsheet->getSheetByName(self::NAMA_SHEET_DATA_DEPARTEMEN) ?? $spreadsheet->getSheet(0);
        $semuaBaris  = $sheetData->toArray(null, true, false, false);

        $judulFile = array_map(
            fn($judul) => strtoupper($this->bersihkanTeksDepartemen($judul)),
            array_slice($semuaBaris[0] ?? [], 0, count(self::KOLOM_TEMPLATE_DEPARTEMEN))
        );

        if ($judulFile !== self::KOLOM_TEMPLATE_DEPARTEMEN) {
            return ['format_valid' => false, 'rows' => []];
        }

        $daftarBaris = [];

        foreach (array_slice($semuaBaris, 1, null, true) as $indeks => $sel) {
            $baris = [
                'baris'           => $indeks + 1,
                'nama_perusahaan' => $this->normalisasiNamaDepartemen($sel[0] ?? ''),
                'nama_divisi'     => $this->normalisasiNamaDepartemen($sel[1] ?? ''),
                'nama_departemen' => $this->normalisasiNamaDepartemen($sel[2] ?? ''),
                'nama_induk'      => $this->normalisasiNamaDepartemen($sel[3] ?? ''),
                'keterangan'      => mb_strtoupper($this->bersihkanTeksDepartemen($sel[4] ?? '')),
            ];

            $barisKosong = $baris['nama_perusahaan'] === ''
                && $baris['nama_divisi'] === ''
                && $baris['nama_departemen'] === ''
                && $baris['nama_induk'] === ''
                && $baris['keterangan'] === '';

            if (!$barisKosong) {
                $daftarBaris[] = $baris;
            }
        }

        return ['format_valid' => true, 'rows' => $daftarBaris];
    }

    private function validasiBarisDepartemen(array $daftarBaris): array
    {
        $log = AppLogger::getLogger('IMPORT-DEPARTEMEN-VALIDASI');
        $log->info("<=== MULAI PROSES VALIDASI " . count($daftarBaris) . " BARIS IMPORT DEPARTEMEN =====>");

        $daftarPerusahaanAktif = MasterPerusahaan::where('status', 'AKTIF')->get(['kd_perusahaan', 'nama']);
        $kdPerusahaanAktif     = $daftarPerusahaanAktif->pluck('kd_perusahaan');

        $perusahaanPerNama = $daftarPerusahaanAktif->groupBy(fn($perusahaan) => $this->normalisasiNamaDepartemen($perusahaan->nama));

        $divisiPerNama = MasterDivisi::whereIn('kd_perusahaan', $kdPerusahaanAktif)
            ->get(['kd_divisi', 'kd_perusahaan', 'nama_divisi', 'status'])
            ->groupBy(fn($divisi) => $this->buatKunciNamaDepartemen($divisi->kd_perusahaan, $this->normalisasiNamaDepartemen($divisi->nama_divisi)));

        $departemenLama = MasterDepartemen::whereIn('kd_perusahaan', $kdPerusahaanAktif)
            ->get(['kd_departemen', 'kd_perusahaan', 'kd_divisi', 'kd_induk', 'nama_departemen', 'status']);

        $departemenLamaPerNama = $departemenLama->groupBy(fn($departemen) => $this->buatKunciNamaDepartemen($departemen->kd_perusahaan, $this->normalisasiNamaDepartemen($departemen->nama_departemen)));

        $kunciNamaLama = [];

        foreach ($departemenLama as $departemen) {
            $kunciNama = $departemen->kd_perusahaan . '|' . ($departemen->kd_divisi ?? '') . '|' . ($departemen->kd_induk ?? '') . '|' . $this->normalisasiNamaDepartemen($departemen->nama_departemen);
            $kunciNamaLama[$kunciNama] = true;
        }

        // Tahap 1: validasi per baris (perusahaan, nama, divisi)
        foreach ($daftarBaris as $indeks => $baris) {
            $pesan = [];

            $daftarBaris[$indeks]['kd_perusahaan']   = null;
            $daftarBaris[$indeks]['kd_divisi']       = null;
            $daftarBaris[$indeks]['divisi_diisi']    = $baris['nama_divisi'] !== '';
            $daftarBaris[$indeks]['indeks_induk']    = null;
            $daftarBaris[$indeks]['kd_induk_lama']   = null;
            $daftarBaris[$indeks]['kd_divisi_induk'] = null;

            $kandidatPerusahaan = $baris['nama_perusahaan'] === '' ? collect() : $perusahaanPerNama->get($baris['nama_perusahaan'], collect());
            $perusahaan         = $kandidatPerusahaan->count() === 1 ? $kandidatPerusahaan->first() : null;

            if ($baris['nama_perusahaan'] === '') {
                $pesan[] = 'Nama perusahaan kosong';
            } elseif ($kandidatPerusahaan->count() === 0) {
                $pesan[] = 'Nama perusahaan tidak ditemukan atau tidak aktif';
            } elseif ($kandidatPerusahaan->count() > 1) {
                $pesan[] = 'Nama perusahaan dipakai lebih dari satu unit, hubungi admin untuk memastikan unit yang dimaksud';
            }

            if ($baris['nama_departemen'] === '') {
                $pesan[] = 'Nama departemen kosong';
            } elseif (mb_strlen($baris['nama_departemen']) > 150) {
                $pesan[] = 'Nama departemen maksimal 150 karakter';
            }

            if (mb_strlen($baris['keterangan']) > 500) {
                $pesan[] = 'Keterangan maksimal 500 karakter';
            }

            if ($perusahaan) {
                $daftarBaris[$indeks]['kd_perusahaan'] = $perusahaan->kd_perusahaan;

                if ($baris['nama_divisi'] !== '') {
                    $kandidatDivisi = $divisiPerNama->get($this->buatKunciNamaDepartemen($perusahaan->kd_perusahaan, $baris['nama_divisi']), collect());
                    $divisiAktif    = $kandidatDivisi->where('status', 'AKTIF');

                    if ($kandidatDivisi->count() === 0) {
                        $pesan[] = 'Divisi "' . $baris['nama_divisi'] . '" tidak ditemukan di perusahaan ini';
                    } elseif ($divisiAktif->count() === 0) {
                        $pesan[] = 'Divisi "' . $baris['nama_divisi'] . '" tidak aktif';
                    } elseif ($divisiAktif->count() > 1) {
                        $pesan[] = 'Nama divisi "' . $baris['nama_divisi'] . '" dipakai lebih dari satu divisi di perusahaan ini, hubungi admin';
                    } else {
                        $daftarBaris[$indeks]['kd_divisi'] = $divisiAktif->first()->kd_divisi;
                    }
                }
            }

            $daftarBaris[$indeks]['pesan'] = $pesan;
        }

        // Tahap 2: cari induk berdasarkan nama (bisa berasal dari file atau dari data yang sudah ada)
        $indeksPerNama = [];

        foreach ($daftarBaris as $indeks => $baris) {
            if ($baris['kd_perusahaan'] && $baris['nama_departemen'] !== '') {
                $indeksPerNama[$this->buatKunciNamaDepartemen($baris['kd_perusahaan'], $baris['nama_departemen'])][] = $indeks;
            }
        }

        foreach ($daftarBaris as $indeks => $baris) {
            if ($baris['nama_induk'] === '' || !$baris['kd_perusahaan']) {
                continue;
            }

            $kunciInduk = $this->buatKunciNamaDepartemen($baris['kd_perusahaan'], $baris['nama_induk']);

            // kandidat dari file (selain baris ini sendiri) dan dari data lama yang aktif
            $kandidatFile = array_values(array_filter($indeksPerNama[$kunciInduk] ?? [], fn($indeksKandidat) => $indeksKandidat !== $indeks));
            $kandidatLama = $departemenLamaPerNama->get($kunciInduk, collect());

            if ($baris['divisi_diisi'] && $baris['kd_divisi']) {
                $kandidatFile = array_values(array_filter($kandidatFile, fn($indeksKandidat) => $daftarBaris[$indeksKandidat]['kd_divisi'] === $baris['kd_divisi']));
                $kandidatLama = $kandidatLama->where('kd_divisi', $baris['kd_divisi']);
            }

            $kandidatLamaAktif = $kandidatLama->where('status', 'AKTIF');
            $jumlahKandidat    = count($kandidatFile) + $kandidatLamaAktif->count();

            if ($jumlahKandidat === 0 && $kandidatLama->count() > 0) {
                $daftarBaris[$indeks]['pesan'][] = 'Induk "' . $baris['nama_induk'] . '" tidak aktif';
            } elseif ($jumlahKandidat === 0) {
                $daftarBaris[$indeks]['pesan'][] = 'Induk "' . $baris['nama_induk'] . '" tidak ditemukan di perusahaan ini' . ($baris['divisi_diisi'] ? ' dan divisi tersebut' : '');
            } elseif ($jumlahKandidat > 1) {
                $daftarBaris[$indeks]['pesan'][] = 'Nama induk "' . $baris['nama_induk'] . '" ada lebih dari satu. Isi NAMA_DIVISI agar induk yang dimaksud jelas';
            } elseif (count($kandidatFile) === 1) {
                $daftarBaris[$indeks]['indeks_induk'] = $kandidatFile[0];
            } else {
                $indukLama = $kandidatLamaAktif->first();

                $daftarBaris[$indeks]['kd_induk_lama']   = $indukLama->kd_departemen;
                $daftarBaris[$indeks]['kd_divisi_induk'] = $indukLama->kd_divisi;
            }
        }

        // Tahap 3: deteksi induk melingkar di dalam file
        $barisMelingkar = [];

        foreach ($daftarBaris as $indeks => $baris) {
            $sudahDilewati = [];
            $indeksSaatIni = $indeks;

            while ($indeksSaatIni !== null) {
                if (isset($sudahDilewati[$indeksSaatIni])) {
                    $daftarBaris[$indeks]['pesan'][] = 'Induk saling berputar (melingkar)';
                    $barisMelingkar[$indeks]         = true;
                    break;
                }

                $sudahDilewati[$indeksSaatIni] = true;
                $indeksSaatIni = $daftarBaris[$indeksSaatIni]['indeks_induk'];
            }
        }

        // Tahap 4: sub-departemen mengikuti divisi induknya. Jika NAMA_DIVISI diisi, harus sama dengan divisi induk.
        foreach ($daftarBaris as $indeks => $baris) {
            if (isset($barisMelingkar[$indeks]) || !$baris['kd_perusahaan']) {
                continue;
            }

            $kdDivisiEfektif = $baris['kd_divisi'];
            $adaInduk        = false;

            if ($baris['kd_induk_lama'] !== null) {
                $adaInduk        = true;
                $kdDivisiEfektif = $baris['kd_divisi_induk'];
            } elseif ($baris['indeks_induk'] !== null) {
                $adaInduk      = true;
                $indeksAkar    = $baris['indeks_induk'];
                $langkah       = 0;

                while ($daftarBaris[$indeksAkar]['indeks_induk'] !== null && $langkah++ <= count($daftarBaris)) {
                    $indeksAkar = $daftarBaris[$indeksAkar]['indeks_induk'];
                }

                $barisAkar       = $daftarBaris[$indeksAkar];
                $kdDivisiEfektif = $barisAkar['kd_induk_lama'] !== null ? $barisAkar['kd_divisi_induk'] : $barisAkar['kd_divisi'];
            }

            if ($adaInduk && $baris['divisi_diisi'] && $baris['kd_divisi'] !== null && $baris['kd_divisi'] !== $kdDivisiEfektif) {
                $daftarBaris[$indeks]['pesan'][] = 'Sub-departemen harus berada di divisi yang sama dengan induknya';
            }

            $daftarBaris[$indeks]['kd_divisi_akhir'] = $kdDivisiEfektif;
        }

        // Tahap 5: nama tidak boleh kembar di perusahaan, divisi, dan induk yang sama
        $kunciNamaDiFile = [];

        foreach ($daftarBaris as $indeks => $baris) {
            $daftarBaris[$indeks]['kd_divisi_akhir'] = $daftarBaris[$indeks]['kd_divisi_akhir'] ?? $baris['kd_divisi'];

            if (!$baris['kd_perusahaan'] || $baris['nama_departemen'] === '') {
                continue;
            }

            $identitasInduk = $baris['indeks_induk'] !== null ? 'f' . $baris['indeks_induk'] : ($baris['kd_induk_lama'] ?? '');
            $kunciNama      = $baris['kd_perusahaan'] . '|' . ($daftarBaris[$indeks]['kd_divisi_akhir'] ?? '') . '|' . $identitasInduk . '|' . $baris['nama_departemen'];

            // data lama hanya bisa bentrok jika induknya juga data lama (atau tidak punya induk)
            $bentrokDataLama = $baris['indeks_induk'] === null && isset($kunciNamaLama[$kunciNama]);

            if ($bentrokDataLama) {
                $daftarBaris[$indeks]['pesan'][] = 'Nama departemen sudah ada di divisi dan induk yang sama';
            } elseif (isset($kunciNamaDiFile[$kunciNama])) {
                $daftarBaris[$indeks]['pesan'][] = 'Nama departemen kembar dengan baris ' . $kunciNamaDiFile[$kunciNama] . ' di divisi dan induk yang sama';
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
    private function urutkanIndukDepartemenDahulu(array $daftarBaris): array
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
                throw new \RuntimeException('Urutan induk departemen tidak dapat ditentukan');
            }

            $sisa = $masihTersisa;
        }

        return $urutan;
    }

    private function createRiwayatDibuatDepartemen(string $kdRiwayat, string $kdDepartemen, string $kdJenisRiwayat, array $nilaiBaru, string $userName): void
    {
        RiwayatDepartemen::create([
            'kd_riwayat_departemen' => $kdRiwayat,
            'kd_departemen'         => $kdDepartemen,
            'kd_jenis_riwayat'      => $kdJenisRiwayat,
            'nama_lama'             => null,
            'nama_baru'             => $nilaiBaru,
            'tgl_berlaku'           => now()->toDateString(),
            'alasan'                => 'Import dari Excel',
        ] + $this->auditFieldsBaru($userName) + $this->deviceFields());
    }

    public function getTemplateImportDepartemen(): string
    {
        $log = AppLogger::getLogger('IMPORT-DEPARTEMEN-TEMPLATE');
        $log->info("<=== MULAI PROSES BUAT TEMPLATE IMPORT DEPARTEMEN =====>");

        $spreadsheet = new Spreadsheet();

        // Sheet 1: tempat mengisi data
        $sheetData = $spreadsheet->getActiveSheet();
        $sheetData->setTitle(self::NAMA_SHEET_DATA_DEPARTEMEN);

        foreach (self::KOLOM_TEMPLATE_DEPARTEMEN as $indeks => $judul) {
            $sheetData->setCellValue([$indeks + 1, 1], $judul);
        }

        $sheetData->getStyle('A1:E1')->getFont()->setBold(true);
        $sheetData->getStyle('A1:E1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheetData->getStyle('A2:E' . (self::BATAS_BARIS_DEPARTEMEN + 1))->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheetData->freezePane('A2');

        foreach (['A' => 40, 'B' => 36, 'C' => 40, 'D' => 40, 'E' => 40] as $kolom => $lebar) {
            $sheetData->getColumnDimension($kolom)->setWidth($lebar);
        }

        // Sheet 2: petunjuk
        $sheetPetunjuk = $spreadsheet->createSheet();
        $sheetPetunjuk->setTitle('PETUNJUK');

        $barisPetunjuk = [
            ['PETUNJUK PENGISIAN'],
            [''],
            ['NAMA_PERUSAHAAN', 'Wajib. Isi dengan nama perusahaan atau cabang persis seperti di sheet DAFTAR_PERUSAHAAN.'],
            ['NAMA_DIVISI', 'Opsional. Kosongkan jika departemen tidak berada di divisi. Isi dengan nama divisi persis seperti di sheet DAFTAR_DIVISI (perusahaan yang sama dan aktif). Untuk sub-departemen, isi sama dengan divisi induknya.'],
            ['NAMA_DEPARTEMEN', 'Wajib. Maksimal 150 karakter. Tidak boleh kembar di divisi dan induk yang sama.'],
            ['NAMA_INDUK', 'Opsional. Kosongkan untuk departemen tingkat atas. Isi dengan nama departemen induknya (di perusahaan yang sama) untuk membuat sub-departemen. Induk boleh berada di baris mana pun di file ini. Jika ada beberapa departemen dengan nama yang sama, isi NAMA_DIVISI agar induknya jelas.'],
            ['KETERANGAN', 'Opsional. Maksimal 500 karakter.'],
            [''],
            ['Kode departemen dibuat otomatis oleh sistem dan dapat diubah nanti lewat tombol Ubah.'],
            [''],
            ['Contoh isian'],
            ['PT CONTOH MAKMUR', 'KEUANGAN', 'AKUNTANSI UMUM', '', 'DEPARTEMEN AKUNTANSI'],
            ['PT CONTOH MAKMUR', 'KEUANGAN', 'PIUTANG', 'AKUNTANSI UMUM', ''],
            [''],
            ['Isi data hanya di sheet DEPARTEMEN. Maksimal ' . self::BATAS_BARIS_DEPARTEMEN . ' baris per file. Semua huruf akan diubah menjadi huruf besar.'],
        ];

        foreach ($barisPetunjuk as $indeks => $nilaiBaris) {
            foreach ($nilaiBaris as $urutan => $nilai) {
                $sheetPetunjuk->setCellValue([$urutan + 1, $indeks + 1], $nilai);
            }
        }

        $sheetPetunjuk->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheetPetunjuk->getStyle('A11')->getFont()->setBold(true);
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
            ->get(['kd_perusahaan', 'kode_cabang', 'nama']);

        foreach ($daftarPerusahaan as $indeks => $perusahaan) {
            $sheetPerusahaan->setCellValue([1, $indeks + 2], $perusahaan->nama);
            $sheetPerusahaan->setCellValue([2, $indeks + 2], $perusahaan->kode_cabang);
        }

        $log->info("berhasil isi sheet DAFTAR_PERUSAHAAN: " . $daftarPerusahaan->count() . " perusahaan aktif");

        // Sheet 4: daftar divisi aktif per perusahaan
        $sheetDivisi = $spreadsheet->createSheet();
        $sheetDivisi->setTitle('DAFTAR_DIVISI');
        $sheetDivisi->setCellValue('A1', 'NAMA_PERUSAHAAN');
        $sheetDivisi->setCellValue('B1', 'NAMA_DIVISI');
        $sheetDivisi->getStyle('A1:B1')->getFont()->setBold(true);
        $sheetDivisi->getColumnDimension('A')->setWidth(50);
        $sheetDivisi->getColumnDimension('B')->setWidth(45);

        $namaPerusahaanPerKd = $daftarPerusahaan->pluck('nama', 'kd_perusahaan');

        $daftarDivisi = MasterDivisi::whereIn('kd_perusahaan', $daftarPerusahaan->pluck('kd_perusahaan'))
            ->where('status', 'AKTIF')
            ->get(['kd_perusahaan', 'nama_divisi'])
            ->sortBy(fn($divisi) => ($namaPerusahaanPerKd[$divisi->kd_perusahaan] ?? '') . '|' . $divisi->nama_divisi)
            ->values();

        foreach ($daftarDivisi as $indeks => $divisi) {
            $sheetDivisi->setCellValue([1, $indeks + 2], $namaPerusahaanPerKd[$divisi->kd_perusahaan] ?? '');
            $sheetDivisi->setCellValue([2, $indeks + 2], $divisi->nama_divisi);
        }

        $log->info("berhasil isi sheet DAFTAR_DIVISI: " . $daftarDivisi->count() . " divisi aktif");

        $spreadsheet->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        $log->info("=== BERHASIL BUAT TEMPLATE IMPORT DEPARTEMEN ===");

        return $isiFile;
    }

    public function getPreviewImportDepartemen(string $pathFile): array
    {
        $log = AppLogger::getLogger('IMPORT-DEPARTEMEN-PREVIEW');

        try {
            $log->info("<=== MULAI PROSES PEMERIKSAAN FILE IMPORT DEPARTEMEN =====>");

            $hasilBaca = $this->readBarisExcelDepartemen($pathFile);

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

            if (count($daftarBaris) > self::BATAS_BARIS_DEPARTEMEN) {
                $log->warning('Jumlah baris melebihi batas: ' . count($daftarBaris));

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_DEPARTEMEN . ' baris per file'];
            }

            $hasilValidasi = $this->validasiBarisDepartemen($daftarBaris);

            $barisTampil = array_map(fn($baris) => [
                'baris'           => $baris['baris'],
                'nama_perusahaan' => $baris['nama_perusahaan'],
                'nama_divisi'     => $baris['nama_divisi'],
                'nama_departemen' => $baris['nama_departemen'],
                'nama_induk'      => $baris['nama_induk'],
                'keterangan'      => $baris['keterangan'],
                'valid'           => $baris['valid'],
                'pesan'           => $baris['pesan'],
            ], $hasilValidasi);

            $jumlahValid = count(array_filter($barisTampil, fn($baris) => $baris['valid']));

            $log->info("=== SELESAI PEMERIKSAAN FILE IMPORT DEPARTEMEN: " . $jumlahValid . " valid, " . (count($barisTampil) - $jumlahValid) . " bermasalah ===");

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
            $log->error('PEMERIKSAAN FILE IMPORT DEPARTEMEN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'File tidak dapat dibaca. Pastikan file berformat .xlsx dan sesuai template',
            ];
        }
    }

    public function createImportDepartemen(string $pathFile, string $userName): array
    {
        $log = AppLogger::getLogger('IMPORT-DEPARTEMEN-SIMPAN');

        try {
            DB::beginTransaction();

            $log->info("<=== MULAI PROSES SIMPAN IMPORT DEPARTEMEN OLEH " . $userName . " =====>");

            $hasilBaca = $this->readBarisExcelDepartemen($pathFile);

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

            if (count($daftarBaris) > self::BATAS_BARIS_DEPARTEMEN) {
                DB::rollBack();
                $log->warning('Jumlah baris melebihi batas (' . count($daftarBaris) . '), proses dibatalkan');

                return ['status' => false, 'code' => 422, 'message' => 'Maksimal ' . self::BATAS_BARIS_DEPARTEMEN . ' baris per file'];
            }

            $hasilValidasi = $this->validasiBarisDepartemen($daftarBaris);

            $adaBarisBermasalah = count(array_filter($hasilValidasi, fn($baris) => !$baris['valid'])) > 0;

            if ($adaBarisBermasalah) {
                DB::rollBack();
                $log->warning('Masih ada baris bermasalah, tidak ada data yang disimpan');

                return ['status' => false, 'code' => 422, 'message' => 'Masih ada baris yang bermasalah. Tidak ada data yang diimport'];
            }

            $jenisDibuat = MasterJenisRiwayatDepartemen::whereRaw('LOWER(kode) = ?', ['dibuat'])
                ->where('status', 'AKTIF')
                ->first();

            if (!$jenisDibuat) {
                throw new \RuntimeException('Jenis riwayat "DIBUAT" belum tersedia. Jalankan seeder JenisRiwayatDepartemenSeeder');
            }

            $perusahaanPerKd = MasterPerusahaan::whereIn('kd_perusahaan', array_column($hasilValidasi, 'kd_perusahaan'))
                ->get(['kd_perusahaan', 'nama'])
                ->keyBy('kd_perusahaan');

            $daftarKdDivisi = array_values(array_filter(array_unique(array_column($hasilValidasi, 'kd_divisi_akhir'))));

            $divisiPerKd = MasterDivisi::whereIn('kd_divisi', $daftarKdDivisi)
                ->get(['kd_divisi', 'nama_divisi'])
                ->keyBy('kd_divisi');

            $urutanIndeks = $this->urutkanIndukDepartemenDahulu($hasilValidasi);
            $log->info("berhasil urutkan baris, induk disimpan lebih dulu dari anaknya");

            $nomorDepartemen = $this->generateNomorAwalDepartemen();
            $nomorRiwayat    = $this->generateNomorAwalRiwayatDepartemen();
            $log->info("berhasil buat code PK departemen dan riwayat departemen");

            // kode yang sudah terpakai per perusahaan, agar kode otomatis tidak bentrok
            $kodeTerpakaiPerPerusahaan = [];

            foreach (MasterDepartemen::whereIn('kd_perusahaan', array_column($hasilValidasi, 'kd_perusahaan'))->get(['kd_perusahaan', 'kode']) as $departemenLama) {
                $kodeTerpakaiPerPerusahaan[$departemenLama->kd_perusahaan][strtolower($departemenLama->kode)] = true;
            }

            $kdPerIndeks = [];

            foreach ($urutanIndeks as $indeks) {
                $baris        = $hasilValidasi[$indeks];
                $kdDepartemen = $this->formatKdDepartemen('DEP-', $nomorDepartemen++);

                $kdInduk = $baris['kd_induk_lama'];

                if ($baris['indeks_induk'] !== null) {
                    $kdInduk = $kdPerIndeks[$baris['indeks_induk']];
                }

                $kdPerIndeks[$indeks] = $kdDepartemen;

                $kodeTerpakaiPerPerusahaan[$baris['kd_perusahaan']] = $kodeTerpakaiPerPerusahaan[$baris['kd_perusahaan']] ?? [];
                $kodeDepartemen = $this->buatKodeDariNamaDepartemen($baris['nama_departemen'], $kodeTerpakaiPerPerusahaan[$baris['kd_perusahaan']]);

                $dataDepartemen = [
                    'kd_departemen'   => $kdDepartemen,
                    'kd_perusahaan'   => $baris['kd_perusahaan'],
                    'kd_divisi'       => $baris['kd_divisi_akhir'],
                    'kd_induk'        => $kdInduk,
                    'kode'            => $kodeDepartemen,
                    'nama_departemen' => $baris['nama_departemen'],
                    'keterangan'      => $baris['keterangan'] === '' ? null : $baris['keterangan'],
                    'status'          => 'AKTIF',
                ] + $this->auditFieldsBaru($userName) + $this->deviceFields();

                MasterDepartemen::create($dataDepartemen);

                $this->createRiwayatDibuatDepartemen(
                    $this->formatKdDepartemen('RWDEP-', $nomorRiwayat++),
                    $kdDepartemen,
                    $jenisDibuat->kd_jenis_riwayat,
                    [
                        'kode'            => $dataDepartemen['kode'],
                        'nama_departemen' => $dataDepartemen['nama_departemen'],
                        'keterangan'      => $dataDepartemen['keterangan'],
                        'kd_perusahaan'   => $dataDepartemen['kd_perusahaan'],
                        'kd_divisi'       => $dataDepartemen['kd_divisi'],
                        'kd_induk'        => $dataDepartemen['kd_induk'],
                        'nama_perusahaan' => $perusahaanPerKd[$baris['kd_perusahaan']]->nama ?? null,
                        'nama_divisi'     => $baris['kd_divisi_akhir'] ? ($divisiPerKd[$baris['kd_divisi_akhir']]->nama_divisi ?? null) : null,
                    ],
                    $userName,
                );
            }

            DB::commit();

            $log->info("=== BERHASIL SIMPAN IMPORT DEPARTEMEN: " . count($urutanIndeks) . " departemen beserta riwayatnya ===");

            return [
                'status'  => true,
                'message' => count($urutanIndeks) . ' departemen berhasil diimport',
                'data'    => ['jumlah' => count($urutanIndeks)],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $log->error('SIMPAN IMPORT DEPARTEMEN GAGAL: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mengimport departemen. Tidak ada data yang tersimpan',
            ];
        }
    }
}
