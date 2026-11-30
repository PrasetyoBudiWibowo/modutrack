<?php

namespace App\Service;

use App\Helper\AppLogger;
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

class ExportDivisiService
{
    public function __construct(private DivisiService $divisiService) {}

    private function susunPohonDivisi(Collection $daftarDivisi, Collection $anakPerInduk, int $level): array
    {
        $hasil = [];

        $daftarUrut = $daftarDivisi->sortBy('nama_divisi', SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($daftarUrut as $divisi) {
            $hasil[] = $divisi + ['level' => $level];

            $daftarAnak = $anakPerInduk->get($divisi['kd_divisi'], collect());
            $hasil      = array_merge($hasil, $this->susunPohonDivisi($daftarAnak, $anakPerInduk, $level + 1));
        }

        return $hasil;
    }

    private function getLabelFilterDivisi(?string $kdPerusahaan, bool $tampilNonaktif): string
    {
        $labelPerusahaan = 'Semua perusahaan';

        if ($kdPerusahaan) {
            $perusahaan      = MasterPerusahaan::where('kd_perusahaan', $kdPerusahaan)->first(['nama']);
            $labelPerusahaan = $perusahaan?->nama ?? $kdPerusahaan;
        }

        $labelStatus = $tampilNonaktif ? 'termasuk yang nonaktif' : 'hanya yang aktif';

        $label = $labelPerusahaan . ', ' . $labelStatus;

        return $label;
    }

    // Isi kolom tanda tangan laporan divisi. Kosongkan array jika tidak perlu TTD.
    // Contoh: [['peran' => 'Dibuat oleh', 'nama' => $userName], ['peran' => 'Mengetahui', 'nama' => 'KEPALA HRD']]
    private function getTandaTanganDivisi(string $userName): array
    {
        $daftarTandaTangan = [];

        return $daftarTandaTangan;
    }

    // Versi terpisah: satu tabel per perusahaan
    private function getDataExportDivisiTerpisah(?string $kdPerusahaan, bool $tampilNonaktif, string $userName): array
    {
        $semuaDivisi = collect($this->divisiService->getAllDivisi($kdPerusahaan));

        if (!$tampilNonaktif) {
            $semuaDivisi = $semuaDivisi->where('status', 'AKTIF');
        }

        $divisiPerKd = $semuaDivisi->keyBy('kd_divisi');

        // Divisi yang induknya tidak ikut tampil dianggap tingkat atas
        $anakPerInduk = $semuaDivisi->groupBy(
            fn($divisi) => ($divisi['kd_induk'] && $divisiPerKd->has($divisi['kd_induk'])) ? $divisi['kd_induk'] : ''
        );

        $daftarPerusahaan = $semuaDivisi
            ->groupBy('kd_perusahaan')
            ->map(fn($daftarDivisi) => $daftarDivisi->first())
            ->sortBy('nama_perusahaan', SORT_NATURAL | SORT_FLAG_CASE);

        $daftarGrup  = [];
        $totalDivisi = 0;

        foreach ($daftarPerusahaan as $kdPerusahaanGrup => $contohDivisi) {
            $divisiTingkatAtas = $anakPerInduk->get('', collect())->where('kd_perusahaan', $kdPerusahaanGrup);
            $barisPohon        = $this->susunPohonDivisi($divisiTingkatAtas, $anakPerInduk, 0);

            $daftarBaris = [];
            $jumlahAktif = 0;

            foreach ($barisPohon as $nomor => $divisi) {
                $induk = $divisi['kd_induk'] ? $divisiPerKd->get($divisi['kd_induk']) : null;
                $aktif = $divisi['status'] === 'AKTIF';

                if ($aktif) {
                    $jumlahAktif++;
                }

                $daftarBaris[] = [
                    'no'          => $nomor + 1,
                    'kode'        => $divisi['kode'],
                    'nama_divisi' => $divisi['nama_divisi'],
                    'nama_induk'  => $induk['nama_divisi'] ?? '-',
                    'keterangan'  => $divisi['keterangan'] ?? '',
                    'status'      => $aktif ? 'Aktif' : 'Nonaktif',
                    'level'       => $divisi['level'],
                    'aktif'       => $aktif,
                ];
            }

            $totalDivisi += count($daftarBaris);

            $daftarGrup[] = [
                'nama_perusahaan' => $contohDivisi['nama_perusahaan'],
                'kode_cabang'     => $contohDivisi['kode_cabang'],
                'baris'           => $daftarBaris,
                'jumlah'          => count($daftarBaris),
                'aktif'           => $jumlahAktif,
                'nonaktif'        => count($daftarBaris) - $jumlahAktif,
            ];
        }

        $data = [
            'judul'        => 'DAFTAR DIVISI',
            'label_filter' => $this->getLabelFilterDivisi($kdPerusahaan, $tampilNonaktif),
            'dicetak'      => 'Dicetak oleh ' . $userName . ' pada ' . Carbon::now('Asia/Jakarta')->format('d-m-Y H:i'),
            'grup'         => $daftarGrup,
            'total_divisi' => $totalDivisi,
            'tanda_tangan' => $this->getTandaTanganDivisi($userName),
        ];

        return $data;
    }

    // Satu baris footer di Excel: label digabung A:E, nilai di kolom F
    private function tulisFooterExcelDivisiTerpisah($sheet, int $baris, string $label, int $nilai): void
    {
        $sheet->setCellValueExplicit("A{$baris}", $label, DataType::TYPE_STRING);
        $sheet->mergeCells("A{$baris}:E{$baris}");
        $sheet->setCellValue("F{$baris}", $nilai);

        $sheet->getStyle("A{$baris}:F{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function buatExcelDivisiTerpisah(array $data): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DIVISI');

        $baris = 1;

        // Judul dan subjudul digabung A:F
        $sheet->setCellValueExplicit("A{$baris}", $data['judul'], DataType::TYPE_STRING);
        $sheet->mergeCells("A{$baris}:F{$baris}");
        $sheet->getStyle("A{$baris}")->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $baris++;

        foreach ([$data['label_filter'], $data['dicetak']] as $teks) {
            $sheet->setCellValueExplicit("A{$baris}", $teks, DataType::TYPE_STRING);
            $sheet->mergeCells("A{$baris}:F{$baris}");
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        $baris++;

        foreach ($data['grup'] as $grup) {
            // Judul perusahaan digabung A:F
            $sheet->setCellValueExplicit("A{$baris}", $grup['nama_perusahaan'] . ' [' . $grup['kode_cabang'] . ']', DataType::TYPE_STRING);
            $sheet->mergeCells("A{$baris}:F{$baris}");
            $sheet->getStyle("A{$baris}")->getFont()->setBold(true);
            $sheet->getStyle("A{$baris}:F{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $baris++;

            // Header kolom
            foreach (['NO', 'KODE', 'NAMA DIVISI', 'INDUK', 'KETERANGAN', 'STATUS'] as $urutan => $label) {
                $sheet->setCellValueExplicit([$urutan + 1, $baris], $label, DataType::TYPE_STRING);
            }

            $sheet->getStyle("A{$baris}:F{$baris}")->getFont()->setBold(true);
            $sheet->getStyle("A{$baris}:F{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
            $sheet->getStyle("A{$baris}:F{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $barisHeader = $baris;
            $baris++;

            // Baris data (teks selalu ditulis sebagai string agar "=..." tidak dijalankan Excel)
            foreach ($grup['baris'] as $divisi) {
                $sheet->setCellValue("A{$baris}", $divisi['no']);
                $sheet->setCellValueExplicit("B{$baris}", (string) $divisi['kode'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$baris}", (string) $divisi['nama_divisi'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D{$baris}", (string) $divisi['nama_induk'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$baris}", (string) $divisi['keterangan'], DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("F{$baris}", (string) $divisi['status'], DataType::TYPE_STRING);

                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$baris}")->getAlignment()->setIndent($divisi['level']);

                if (!$divisi['aktif']) {
                    $sheet->getStyle("A{$baris}:F{$baris}")->getFont()->getColor()->setRGB('9CA3AF');
                }

                $baris++;
            }

            $barisTerakhir = max($baris - 1, $barisHeader);

            $sheet->getStyle("A{$barisHeader}:F{$barisTerakhir}")
                ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

            // Footer per perusahaan
            $this->tulisFooterExcelDivisiTerpisah($sheet, $baris++, 'Jumlah divisi', $grup['jumlah']);
            $this->tulisFooterExcelDivisiTerpisah($sheet, $baris++, 'Aktif', $grup['aktif']);
            $this->tulisFooterExcelDivisiTerpisah($sheet, $baris++, 'Nonaktif', $grup['nonaktif']);

            $baris++;
        }

        // Footer seluruh perusahaan
        $this->tulisFooterExcelDivisiTerpisah($sheet, $baris, 'TOTAL SEMUA DIVISI', $data['total_divisi']);
        $baris++;

        // Kolom tanda tangan: dibagi rata di A:F
        $jumlahTtd = count($data['tanda_tangan']);

        if ($jumlahTtd > 0) {
            $baris    += 2;
            $daftarHuruf = ['A', 'B', 'C', 'D', 'E', 'F'];
            $lebarBlok   = max(intdiv(6, $jumlahTtd), 1);

            foreach ($data['tanda_tangan'] as $urutan => $tandaTangan) {
                $awal  = min($urutan * $lebarBlok, 5);
                $akhir = min($awal + $lebarBlok - 1, 5);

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

        foreach (['A' => 6, 'B' => 14, 'C' => 40, 'D' => 30, 'E' => 36, 'F' => 12] as $huruf => $lebar) {
            $sheet->getColumnDimension($huruf)->setWidth($lebar);
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        return $isiFile;
    }

    private function buatPdfDivisiTerpisah(array $data): string
    {
        $pdf = Pdf::loadView('export.divisi.divisi-terpisah', ['data' => $data])->setPaper('a4', 'portrait');

        $isiFile = $pdf->output();

        return $isiFile;
    }

    // Versi digabung: semua perusahaan dalam satu tabel, nomor berlanjut, ada kolom PERUSAHAAN
    private function getDataExportDivisiGabung(?string $kdPerusahaan, bool $tampilNonaktif, string $userName): array
    {
        $dataTerpisah = $this->getDataExportDivisiTerpisah($kdPerusahaan, $tampilNonaktif, $userName);

        $daftarBaris = [];
        $nomor       = 0;
        $jumlahAktif = 0;

        foreach ($dataTerpisah['grup'] as $grup) {
            foreach ($grup['baris'] as $divisi) {
                $nomor++;

                if ($divisi['aktif']) {
                    $jumlahAktif++;
                }

                $daftarBaris[] = [
                    'no'              => $nomor,
                    'nama_perusahaan' => $grup['nama_perusahaan'],
                    'kode'            => $divisi['kode'],
                    'nama_divisi'     => $divisi['nama_divisi'],
                    'nama_induk'      => $divisi['nama_induk'],
                    'keterangan'      => $divisi['keterangan'],
                    'status'          => $divisi['status'],
                    'level'           => $divisi['level'],
                    'aktif'           => $divisi['aktif'],
                ];
            }
        }

        $data = [
            'judul'        => $dataTerpisah['judul'],
            'label_filter' => $dataTerpisah['label_filter'],
            'dicetak'      => $dataTerpisah['dicetak'],
            'baris'        => $daftarBaris,
            'total_divisi' => $nomor,
            'aktif'        => $jumlahAktif,
            'nonaktif'     => $nomor - $jumlahAktif,
            'tanda_tangan' => $dataTerpisah['tanda_tangan'],
        ];

        return $data;
    }

    // Satu baris footer di Excel versi gabung: label digabung A:F, nilai di kolom G
    private function tulisFooterExcelDivisiGabung($sheet, int $baris, string $label, int $nilai): void
    {
        $sheet->setCellValueExplicit("A{$baris}", $label, DataType::TYPE_STRING);
        $sheet->mergeCells("A{$baris}:F{$baris}");
        $sheet->setCellValue("G{$baris}", $nilai);

        $sheet->getStyle("A{$baris}:G{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function buatExcelDivisiGabung(array $data): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DIVISI');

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

        // Header kolom
        foreach (['NO', 'PERUSAHAAN', 'KODE', 'NAMA DIVISI', 'INDUK', 'KETERANGAN', 'STATUS'] as $urutan => $label) {
            $sheet->setCellValueExplicit([$urutan + 1, $baris], $label, DataType::TYPE_STRING);
        }

        $sheet->getStyle("A{$baris}:G{$baris}")->getFont()->setBold(true);
        $sheet->getStyle("A{$baris}:G{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $sheet->getStyle("A{$baris}:G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $barisHeader = $baris;
        $baris++;

        // Baris data (teks selalu ditulis sebagai string agar "=..." tidak dijalankan Excel)
        foreach ($data['baris'] as $divisi) {
            $sheet->setCellValue("A{$baris}", $divisi['no']);
            $sheet->setCellValueExplicit("B{$baris}", (string) $divisi['nama_perusahaan'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$baris}", (string) $divisi['kode'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$baris}", (string) $divisi['nama_divisi'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$baris}", (string) $divisi['nama_induk'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$baris}", (string) $divisi['keterangan'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$baris}", (string) $divisi['status'], DataType::TYPE_STRING);

            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$baris}")->getAlignment()->setIndent($divisi['level']);

            if (!$divisi['aktif']) {
                $sheet->getStyle("A{$baris}:G{$baris}")->getFont()->getColor()->setRGB('9CA3AF');
            }

            $baris++;
        }

        $barisTerakhir = max($baris - 1, $barisHeader);

        $sheet->getStyle("A{$barisHeader}:G{$barisTerakhir}")
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Header tetap terlihat saat scroll, dan bisa difilter per perusahaan
        $sheet->freezePane('A' . ($barisHeader + 1));
        $sheet->setAutoFilter("A{$barisHeader}:G{$barisTerakhir}");

        // Footer total
        $this->tulisFooterExcelDivisiGabung($sheet, $baris++, 'TOTAL SEMUA DIVISI', $data['total_divisi']);
        $this->tulisFooterExcelDivisiGabung($sheet, $baris++, 'Aktif', $data['aktif']);
        $this->tulisFooterExcelDivisiGabung($sheet, $baris++, 'Nonaktif', $data['nonaktif']);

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

        foreach (['A' => 6, 'B' => 28, 'C' => 12, 'D' => 40, 'E' => 30, 'F' => 30, 'G' => 12] as $huruf => $lebar) {
            $sheet->getColumnDimension($huruf)->setWidth($lebar);
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        return $isiFile;
    }

    private function buatPdfDivisiGabung(array $data): string
    {
        $pdf = Pdf::loadView('export.divisi.divisi-gabung', ['data' => $data])->setPaper('a4', 'portrait');

        $isiFile = $pdf->output();

        return $isiFile;
    }

    // $format: 'terpisah' (satu tabel per perusahaan) atau 'gabung' (satu tabel untuk semua)
    public function getExportExcelDivisi(?string $kdPerusahaan, bool $tampilNonaktif, string $format, string $userName): string
    {
        $log = AppLogger::getLogger('EXPORT-DIVISI-EXCEL');
        $log->info("<=== MULAI PROSES EXPORT DIVISI KE EXCEL (" . $format . ") OLEH " . $userName . " =====>");

        if ($format === 'gabung') {
            $data    = $this->getDataExportDivisiGabung($kdPerusahaan, $tampilNonaktif, $userName);
            $isiFile = $this->buatExcelDivisiGabung($data);
        } else {
            $data    = $this->getDataExportDivisiTerpisah($kdPerusahaan, $tampilNonaktif, $userName);
            $isiFile = $this->buatExcelDivisiTerpisah($data);
        }

        $log->info("=== BERHASIL EXPORT DIVISI KE EXCEL: " . $data['total_divisi'] . " divisi ===");

        return $isiFile;
    }

    public function getExportPdfDivisi(?string $kdPerusahaan, bool $tampilNonaktif, string $format, string $userName): string
    {
        $log = AppLogger::getLogger('EXPORT-DIVISI-PDF');
        $log->info("<=== MULAI PROSES EXPORT DIVISI KE PDF (" . $format . ") OLEH " . $userName . " =====>");

        if ($format === 'gabung') {
            $data    = $this->getDataExportDivisiGabung($kdPerusahaan, $tampilNonaktif, $userName);
            $isiFile = $this->buatPdfDivisiGabung($data);
        } else {
            $data    = $this->getDataExportDivisiTerpisah($kdPerusahaan, $tampilNonaktif, $userName);
            $isiFile = $this->buatPdfDivisiTerpisah($data);
        }

        $log->info("=== BERHASIL EXPORT DIVISI KE PDF: " . $data['total_divisi'] . " divisi ===");

        return $isiFile;
    }
}
