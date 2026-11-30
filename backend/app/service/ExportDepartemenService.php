<?php

namespace App\Service;

use App\Helper\AppLogger;
use App\Models\MasterDivisi;
use App\Models\MasterPerusahaan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportDepartemenService
{
    private const FILTER_TANPA_DIVISI = '__TANPA__';

    public function __construct(private DepartemenService $departemenService) {}

    // =====================================================================
    // DEPARTEMEN
    // =====================================================================

    private function susunPohonDepartemen(Collection $daftarDepartemen, Collection $anakPerInduk, int $level): array
    {
        $hasil = [];

        $daftarUrut = $daftarDepartemen->sortBy('nama_departemen', SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($daftarUrut as $departemen) {
            $hasil[] = $departemen + ['level' => $level];

            $daftarAnak = $anakPerInduk->get($departemen['kd_departemen'], collect());
            $hasil      = array_merge($hasil, $this->susunPohonDepartemen($daftarAnak, $anakPerInduk, $level + 1));
        }

        return $hasil;
    }

    // Departemen tingkat atas diurutkan per divisi (nama divisi A-Z, "tanpa divisi" paling akhir), lalu per nama
    private function urutkanTingkatAtasDepartemen(Collection $daftarDepartemen): Collection
    {
        $daftarUrut = $daftarDepartemen->sort(function ($kiri, $kanan) {
            $divisiKiri  = $kiri['nama_divisi'] ?? null;
            $divisiKanan = $kanan['nama_divisi'] ?? null;

            if ($divisiKiri === null && $divisiKanan !== null) {
                return 1;
            }

            if ($divisiKiri !== null && $divisiKanan === null) {
                return -1;
            }

            $banding = strnatcasecmp((string) $divisiKiri, (string) $divisiKanan);

            if ($banding !== 0) {
                return $banding;
            }

            return strnatcasecmp($kiri['nama_departemen'], $kanan['nama_departemen']);
        })->values();

        return $daftarUrut;
    }

    private function getLabelFilterDepartemen(?string $kdPerusahaan, ?string $kdDivisi, bool $tampilNonaktif): string
    {
        $labelPerusahaan = 'Semua perusahaan';

        if ($kdPerusahaan) {
            $perusahaan      = MasterPerusahaan::where('kd_perusahaan', $kdPerusahaan)->first(['nama']);
            $labelPerusahaan = $perusahaan?->nama ?? $kdPerusahaan;
        }

        $labelDivisi = 'semua divisi';

        if ($kdDivisi === self::FILTER_TANPA_DIVISI) {
            $labelDivisi = 'tanpa divisi';
        } elseif ($kdDivisi) {
            $divisi      = MasterDivisi::where('kd_divisi', $kdDivisi)->first(['nama_divisi']);
            $labelDivisi = 'divisi ' . ($divisi?->nama_divisi ?? $kdDivisi);
        }

        $labelStatus = $tampilNonaktif ? 'termasuk yang nonaktif' : 'hanya yang aktif';

        $label = $labelPerusahaan . ', ' . $labelDivisi . ', ' . $labelStatus;

        return $label;
    }

    // Isi kolom tanda tangan laporan departemen. Kosongkan array jika tidak perlu TTD.
    // Contoh: [['peran' => 'Dibuat oleh', 'nama' => $userName], ['peran' => 'Mengetahui', 'nama' => 'KEPALA HRD']]
    private function getTandaTanganDepartemen(string $userName): array
    {
        $daftarTandaTangan = [];

        return $daftarTandaTangan;
    }

    private function getDataExportDepartemenTerpisah(?string $kdPerusahaan, ?string $kdDivisi, bool $tampilNonaktif, string $userName): array
    {
        $semuaDepartemen = collect($this->departemenService->getAllDepartemen($kdPerusahaan));

        if (!$tampilNonaktif) {
            $semuaDepartemen = $semuaDepartemen->where('status', 'AKTIF');
        }

        if ($kdDivisi === self::FILTER_TANPA_DIVISI) {
            $semuaDepartemen = $semuaDepartemen->whereNull('kd_divisi');
        } elseif ($kdDivisi) {
            $semuaDepartemen = $semuaDepartemen->where('kd_divisi', $kdDivisi);
        }

        $departemenPerKd = $semuaDepartemen->keyBy('kd_departemen');

        // Departemen yang induknya tidak ikut tampil dianggap tingkat atas
        $anakPerInduk = $semuaDepartemen->groupBy(
            fn($departemen) => ($departemen['kd_induk'] && $departemenPerKd->has($departemen['kd_induk'])) ? $departemen['kd_induk'] : ''
        );

        $daftarPerusahaan = $semuaDepartemen
            ->groupBy('kd_perusahaan')
            ->map(fn($daftarDepartemen) => $daftarDepartemen->first())
            ->sortBy('nama_perusahaan', SORT_NATURAL | SORT_FLAG_CASE);

        $daftarGrup       = [];
        $totalDepartemen  = 0;

        foreach ($daftarPerusahaan as $kdPerusahaanGrup => $contohDepartemen) {
            $departemenTingkatAtas = $this->urutkanTingkatAtasDepartemen(
                $anakPerInduk->get('', collect())->where('kd_perusahaan', $kdPerusahaanGrup)
            );

            $barisPohon = [];

            foreach ($departemenTingkatAtas as $departemenAtas) {
                $daftarAnak = $anakPerInduk->get($departemenAtas['kd_departemen'], collect());
                $barisPohon = array_merge(
                    $barisPohon,
                    [$departemenAtas + ['level' => 0]],
                    $this->susunPohonDepartemen($daftarAnak, $anakPerInduk, 1)
                );
            }

            $daftarBaris = [];
            $jumlahAktif = 0;

            foreach ($barisPohon as $nomor => $departemen) {
                $induk = $departemen['kd_induk'] ? $departemenPerKd->get($departemen['kd_induk']) : null;
                $aktif = $departemen['status'] === 'AKTIF';

                if ($aktif) {
                    $jumlahAktif++;
                }

                $daftarBaris[] = [
                    'no'              => $nomor + 1,
                    'kode'            => $departemen['kode'],
                    'nama_departemen' => $departemen['nama_departemen'],
                    'nama_divisi'     => $departemen['nama_divisi'] ?? '-',
                    'nama_induk'      => $induk['nama_departemen'] ?? '-',
                    'keterangan'      => $departemen['keterangan'] ?? '',
                    'status'          => $aktif ? 'Aktif' : 'Nonaktif',
                    'level'           => $departemen['level'],
                    'aktif'           => $aktif,
                ];
            }

            $totalDepartemen += count($daftarBaris);

            $daftarGrup[] = [
                'nama_perusahaan' => $contohDepartemen['nama_perusahaan'],
                'kode_cabang'     => $contohDepartemen['kode_cabang'],
                'baris'           => $daftarBaris,
                'jumlah'          => count($daftarBaris),
                'aktif'           => $jumlahAktif,
                'nonaktif'        => count($daftarBaris) - $jumlahAktif,
            ];
        }

        $data = [
            'judul'            => 'DAFTAR DEPARTEMEN',
            'label_filter'     => $this->getLabelFilterDepartemen($kdPerusahaan, $kdDivisi, $tampilNonaktif),
            'dicetak'          => 'Dicetak oleh ' . $userName . ' pada ' . Carbon::now('Asia/Jakarta')->format('d-m-Y H:i'),
            'grup'             => $daftarGrup,
            'total_departemen' => $totalDepartemen,
            'tanda_tangan'     => $this->getTandaTanganDepartemen($userName),
        ];

        return $data;
    }

    // Satu baris footer di Excel: label digabung A:F, nilai di kolom G
    private function tulisFooterExcelDepartemenTerpisah($sheet, int $baris, string $label, int $nilai): void
    {
        $sheet->setCellValueExplicit("A{$baris}", $label, DataType::TYPE_STRING);
        $sheet->mergeCells("A{$baris}:F{$baris}");
        $sheet->setCellValue("G{$baris}", $nilai);

        $sheet->getStyle("A{$baris}:G{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function buatExcelDepartemenTerpisah(array $data): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DEPARTEMEN');

        $baris = 1;

        // Judul dan subjudul digabung A:G
        $sheet->setCellValueExplicit("A{$baris}", $data['judul'], DataType::TYPE_STRING);
        $sheet->mergeCells("A{$baris}:G{$baris}");
        $sheet->getStyle("A{$baris}")->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $baris++;

        foreach ([$data['label_filter'], $data['dicetak']] as $teks) {
            $sheet->setCellValueExplicit("A{$baris}", $teks, DataType::TYPE_STRING);
            $sheet->mergeCells("A{$baris}:G{$baris}");
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        $baris++;

        foreach ($data['grup'] as $grup) {
            // Judul perusahaan digabung A:G
            $sheet->setCellValueExplicit("A{$baris}", $grup['nama_perusahaan'] . ' [' . $grup['kode_cabang'] . ']', DataType::TYPE_STRING);
            $sheet->mergeCells("A{$baris}:G{$baris}");
            $sheet->getStyle("A{$baris}")->getFont()->setBold(true);
            $sheet->getStyle("A{$baris}:G{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $baris++;

            // Header kolom
            foreach (['NO', 'KODE', 'NAMA DEPARTEMEN', 'DIVISI', 'INDUK', 'KETERANGAN', 'STATUS'] as $urutan => $label) {
                $sheet->setCellValueExplicit([$urutan + 1, $baris], $label, DataType::TYPE_STRING);
            }

            $sheet->getStyle("A{$baris}:G{$baris}")->getFont()->setBold(true);
            $sheet->getStyle("A{$baris}:G{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
            $sheet->getStyle("A{$baris}:G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $barisHeader = $baris;
            $baris++;

            // Baris data (teks selalu ditulis sebagai string agar "=..." tidak dijalankan Excel)
            foreach ($grup['baris'] as $departemen) {
                $sheet->setCellValue("A{$baris}", $departemen['no']);
                $sheet->setCellValueExplicit("B{$baris}", (string) $departemen['kode'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$baris}", (string) $departemen['nama_departemen'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D{$baris}", (string) $departemen['nama_divisi'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$baris}", (string) $departemen['nama_induk'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("F{$baris}", (string) $departemen['keterangan'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("G{$baris}", (string) $departemen['status'], DataType::TYPE_STRING);

                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$baris}")->getAlignment()->setIndent($departemen['level']);

                if (!$departemen['aktif']) {
                    $sheet->getStyle("A{$baris}:G{$baris}")->getFont()->getColor()->setRGB('9CA3AF');
                }

                $baris++;
            }

            $barisTerakhir = max($baris - 1, $barisHeader);

            $sheet->getStyle("A{$barisHeader}:G{$barisTerakhir}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

            // Footer per perusahaan
            $this->tulisFooterExcelDepartemenTerpisah($sheet, $baris++, 'Jumlah departemen', $grup['jumlah']);
            $this->tulisFooterExcelDepartemenTerpisah($sheet, $baris++, 'Aktif', $grup['aktif']);
            $this->tulisFooterExcelDepartemenTerpisah($sheet, $baris++, 'Nonaktif', $grup['nonaktif']);

            $baris++;
        }

        // Footer seluruh perusahaan
        $this->tulisFooterExcelDepartemenTerpisah($sheet, $baris, 'TOTAL SEMUA DEPARTEMEN', $data['total_departemen']);
        $baris++;

        // Kolom tanda tangan: dibagi rata di A:G
        $jumlahTtd = count($data['tanda_tangan']);

        if ($jumlahTtd > 0) {
            $baris      += 2;
            $daftarHuruf = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
            $lebarBlok   = max(intdiv(7, $jumlahTtd), 1);

            foreach ($data['tanda_tangan'] as $urutan => $tandaTangan) {
                $awal  = min($urutan * $lebarBlok, 6);
                $akhir = min($awal + $lebarBlok - 1, 6);

                $hurufAwal  = $daftarHuruf[$awal];
                $hurufAkhir = $daftarHuruf[$akhir];

                $sheet->setCellValueExplicit("{$hurufAwal}{$baris}", (string) $tandaTangan['peran'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("{$hurufAwal}" . ($baris + 4), '( ' . $tandaTangan['nama'] . ' )', DataType::TYPE_STRING);

                if ($akhir > $awal) {
                    $sheet->mergeCells("{$hurufAwal}{$baris}:{$hurufAkhir}{$baris}");
                    $sheet->mergeCells("{$hurufAwal}" . ($baris + 4) . ":{$hurufAkhir}" . ($baris + 4));
                }

                $sheet->getStyle("{$hurufAwal}{$baris}:{$hurufAkhir}" . ($baris + 4))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        foreach (['A' => 6, 'B' => 14, 'C' => 40, 'D' => 28, 'E' => 30, 'F' => 34, 'G' => 12] as $huruf => $lebar) {
            $sheet->getColumnDimension($huruf)->setWidth($lebar);
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        return $isiFile;
    }

    private function buatPdfDepartemenTerpisah(array $data): string
    {
        $pdf = Pdf::loadView('export.departemen.departemen-terpisah', ['data' => $data])->setPaper('a4', 'landscape');

        $isiFile = $pdf->output();

        return $isiFile;
    }

    // Versi digabung: semua perusahaan dalam satu tabel, nomor berlanjut, ada kolom PERUSAHAAN
    private function getDataExportDepartemenGabung(?string $kdPerusahaan, ?string $kdDivisi, bool $tampilNonaktif, string $userName): array
    {
        $dataTerpisah = $this->getDataExportDepartemenTerpisah($kdPerusahaan, $kdDivisi, $tampilNonaktif, $userName);

        $daftarBaris = [];
        $nomor       = 0;
        $jumlahAktif = 0;

        foreach ($dataTerpisah['grup'] as $grup) {
            foreach ($grup['baris'] as $departemen) {
                $nomor++;

                if ($departemen['aktif']) {
                    $jumlahAktif++;
                }

                $daftarBaris[] = [
                    'no'              => $nomor,
                    'nama_perusahaan' => $grup['nama_perusahaan'],
                    'kode'            => $departemen['kode'],
                    'nama_departemen' => $departemen['nama_departemen'],
                    'nama_divisi'     => $departemen['nama_divisi'],
                    'nama_induk'      => $departemen['nama_induk'],
                    'keterangan'      => $departemen['keterangan'],
                    'status'          => $departemen['status'],
                    'level'           => $departemen['level'],
                    'aktif'           => $departemen['aktif'],
                ];
            }
        }

        $data = [
            'judul'            => $dataTerpisah['judul'],
            'label_filter'     => $dataTerpisah['label_filter'],
            'dicetak'          => $dataTerpisah['dicetak'],
            'baris'            => $daftarBaris,
            'total_departemen' => $nomor,
            'aktif'            => $jumlahAktif,
            'nonaktif'         => $nomor - $jumlahAktif,
            'tanda_tangan'     => $dataTerpisah['tanda_tangan'],
        ];

        return $data;
    }

    // Satu baris footer di Excel versi gabung: label digabung A:G, nilai di kolom H
    private function tulisFooterExcelDepartemenGabung($sheet, int $baris, string $label, int $nilai): void
    {
        $sheet->setCellValueExplicit("A{$baris}", $label, DataType::TYPE_STRING);
        $sheet->mergeCells("A{$baris}:G{$baris}");
        $sheet->setCellValue("H{$baris}", $nilai);

        $sheet->getStyle("A{$baris}:H{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function buatExcelDepartemenGabung(array $data): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DEPARTEMEN');

        $baris = 1;

        // Judul dan subjudul digabung A:H
        $sheet->setCellValueExplicit("A{$baris}", $data['judul'], DataType::TYPE_STRING);
        $sheet->mergeCells("A{$baris}:H{$baris}");
        $sheet->getStyle("A{$baris}")->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $baris++;

        foreach ([$data['label_filter'], $data['dicetak']] as $teks) {
            $sheet->setCellValueExplicit("A{$baris}", $teks, DataType::TYPE_STRING);
            $sheet->mergeCells("A{$baris}:H{$baris}");
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        $baris++;

        // Header kolom
        foreach (['NO', 'PERUSAHAAN', 'KODE', 'NAMA DEPARTEMEN', 'DIVISI', 'INDUK', 'KETERANGAN', 'STATUS'] as $urutan => $label) {
            $sheet->setCellValueExplicit([$urutan + 1, $baris], $label, DataType::TYPE_STRING);
        }

        $sheet->getStyle("A{$baris}:H{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}:H{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheet->getStyle("A{$baris}:H{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $barisHeader = $baris;
        $baris++;

        // Baris data (teks selalu ditulis sebagai string agar "=..." tidak dijalankan Excel)
        foreach ($data['baris'] as $departemen) {
            $sheet->setCellValue("A{$baris}", $departemen['no']);
            $sheet->setCellValueExplicit("B{$baris}", (string) $departemen['nama_perusahaan'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$baris}", (string) $departemen['kode'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$baris}", (string) $departemen['nama_departemen'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$baris}", (string) $departemen['nama_divisi'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$baris}", (string) $departemen['nama_induk'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$baris}", (string) $departemen['keterangan'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$baris}", (string) $departemen['status'], DataType::TYPE_STRING);

            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$baris}")->getAlignment()->setIndent($departemen['level']);

            if (!$departemen['aktif']) {
                $sheet->getStyle("A{$baris}:H{$baris}")->getFont()->getColor()->setRGB('9CA3AF');
            }

            $baris++;
        }

        $barisTerakhir = max($baris - 1, $barisHeader);

        $sheet->getStyle("A{$barisHeader}:H{$barisTerakhir}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Header tetap terlihat saat scroll, dan bisa difilter per perusahaan
        $sheet->freezePane('A' . ($barisHeader + 1));
        $sheet->setAutoFilter("A{$barisHeader}:H{$barisTerakhir}");

        // Footer total
        $this->tulisFooterExcelDepartemenGabung($sheet, $baris++, 'TOTAL SEMUA DEPARTEMEN', $data['total_departemen']);
        $this->tulisFooterExcelDepartemenGabung($sheet, $baris++, 'Aktif', $data['aktif']);
        $this->tulisFooterExcelDepartemenGabung($sheet, $baris++, 'Nonaktif', $data['nonaktif']);

        // Kolom tanda tangan: dibagi rata di A:H
        $jumlahTtd = count($data['tanda_tangan']);

        if ($jumlahTtd > 0) {
            $baris      += 2;
            $daftarHuruf = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
            $lebarBlok   = max(intdiv(8, $jumlahTtd), 1);

            foreach ($data['tanda_tangan'] as $urutan => $tandaTangan) {
                $awal  = min($urutan * $lebarBlok, 7);
                $akhir = min($awal + $lebarBlok - 1, 7);

                $hurufAwal  = $daftarHuruf[$awal];
                $hurufAkhir = $daftarHuruf[$akhir];

                $sheet->setCellValueExplicit("{$hurufAwal}{$baris}", (string) $tandaTangan['peran'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("{$hurufAwal}" . ($baris + 4), '( ' . $tandaTangan['nama'] . ' )', DataType::TYPE_STRING);

                if ($akhir > $awal) {
                    $sheet->mergeCells("{$hurufAwal}{$baris}:{$hurufAkhir}{$baris}");
                    $sheet->mergeCells("{$hurufAwal}" . ($baris + 4) . ":{$hurufAkhir}" . ($baris + 4));
                }

                $sheet->getStyle("{$hurufAwal}{$baris}:{$hurufAkhir}" . ($baris + 4))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        foreach (['A' => 6, 'B' => 28, 'C' => 12, 'D' => 40, 'E' => 28, 'F' => 30, 'G' => 34, 'H' => 12] as $huruf => $lebar) {
            $sheet->getColumnDimension($huruf)->setWidth($lebar);
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        return $isiFile;
    }

    private function buatPdfDepartemenGabung(array $data): string
    {
        $pdf = Pdf::loadView('export.departemen.departemen-gabung', ['data' => $data])->setPaper('a4', 'landscape');

        $isiFile = $pdf->output();

        return $isiFile;
    }

    // $format: 'terpisah' (satu tabel per perusahaan) atau 'gabung' (satu tabel untuk semua)
    // $kdDivisi: kosong = semua divisi, '__TANPA__' = hanya yang tanpa divisi, selain itu kode divisi
    public function getExportExcelDepartemen(?string $kdPerusahaan, ?string $kdDivisi, bool $tampilNonaktif, string $format, string $userName): string
    {
        $log = AppLogger::getLogger('EXPORT-DEPARTEMEN-EXCEL');
        $log->info("<=== MULAI PROSES EXPORT DEPARTEMEN KE EXCEL (" . $format . ") OLEH " . $userName . " =====>");

        if ($format === 'gabung') {
            $data    = $this->getDataExportDepartemenGabung($kdPerusahaan, $kdDivisi, $tampilNonaktif, $userName);
            $isiFile = $this->buatExcelDepartemenGabung($data);
        } else {
            $data    = $this->getDataExportDepartemenTerpisah($kdPerusahaan, $kdDivisi, $tampilNonaktif, $userName);
            $isiFile = $this->buatExcelDepartemenTerpisah($data);
        }

        $log->info("=== BERHASIL EXPORT DEPARTEMEN KE EXCEL: " . $data['total_departemen'] . " departemen ===");

        return $isiFile;
    }

    public function getExportPdfDepartemen(?string $kdPerusahaan, ?string $kdDivisi, bool $tampilNonaktif, string $format, string $userName): string
    {
        $log = AppLogger::getLogger('EXPORT-DEPARTEMEN-PDF');
        $log->info("<=== MULAI PROSES EXPORT DEPARTEMEN KE PDF (" . $format . ") OLEH " . $userName . " =====>");

        if ($format === 'gabung') {
            $data    = $this->getDataExportDepartemenGabung($kdPerusahaan, $kdDivisi, $tampilNonaktif, $userName);
            $isiFile = $this->buatPdfDepartemenGabung($data);
        } else {
            $data    = $this->getDataExportDepartemenTerpisah($kdPerusahaan, $kdDivisi, $tampilNonaktif, $userName);
            $isiFile = $this->buatPdfDepartemenTerpisah($data);
        }

        $log->info("=== BERHASIL EXPORT DEPARTEMEN KE PDF: " . $data['total_departemen'] . " departemen ===");

        return $isiFile;
    }
}
