<?php

namespace App\Service;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportJabatanService
{
    private const LABEL_CAKUPAN = [
        'tampilan'   => 'Sesuai tampilan di layar',
        'semua'      => 'Semua jabatan',
        'perusahaan' => 'Per perusahaan',
        'cabang'     => 'Satu jabatan beserta semua bawahannya',
    ];

    private const LABEL_BENTUK = [
        'datar'          => 'Daftar datar (satu sheet)',
        'per-perusahaan' => 'Satu sheet per perusahaan',
        'pohon'          => 'Susunan pohon (dengan indentasi dan kolom tingkat)',
    ];

    public function __construct(private JabatanService $jabatanService) {}

    // =====================================================================
    // PEMILIHAN DATA
    // =====================================================================

    private function ambilDescendant(Collection $semua, string $kdAkar): array
    {
        $anakPerInduk = $semua->whereNotNull('kd_induk')->groupBy('kd_induk');
        $hasil        = [];
        $antrian      = [$kdAkar];

        while ($antrian) {
            $kdInduk = array_shift($antrian);

            foreach ($anakPerInduk->get($kdInduk, collect()) as $anak) {
                if (in_array($anak['kd_jabatan'], $hasil, true) || $anak['kd_jabatan'] === $kdAkar) {
                    continue;
                }

                $hasil[]   = $anak['kd_jabatan'];
                $antrian[] = $anak['kd_jabatan'];
            }
        }

        return $hasil;
    }

    private function pilihBaris(Collection $semua, array $opsi): Collection
    {
        $cakupan = $opsi['cakupan'];

        if ($cakupan === 'tampilan') {
            $terpilih = $semua->whereIn('kd_jabatan', $opsi['kd_jabatan'] ?? []);
        } elseif ($cakupan === 'perusahaan') {
            $terpilih = $semua->whereIn('kd_perusahaan', $opsi['kd_perusahaan'] ?? []);
        } elseif ($cakupan === 'cabang') {
            $kdAkar = (string) ($opsi['kd_jabatan_akar'] ?? '');
            $daftar = $this->ambilDescendant($semua, $kdAkar);

            if ($opsi['sertakan_akar']) {
                $daftar[] = $kdAkar;
            }

            $terpilih = $semua->whereIn('kd_jabatan', $daftar);
        } else {
            $terpilih = $semua;
        }

        if (!$opsi['tampil_nonaktif']) {
            $terpilih = $terpilih->where('status', 'AKTIF');
        }

        return $terpilih->values();
    }

    // Kelompokkan per perusahaan, atasan selalu sebelum bawahan.
    // Jabatan yang atasannya tidak ikut terpilih dianggap tingkat atas (tingkat 0).
    private function susunPohon(Collection $terpilih): array
    {
        $kdTerpilih   = $terpilih->pluck('kd_jabatan')->flip();
        $anakPerInduk = $terpilih->groupBy(
            fn($j) => ($j['kd_induk'] && $kdTerpilih->has($j['kd_induk'])) ? $j['kd_induk'] : ''
        );

        $dikunjungi = [];
        $grupPerKd  = [];

        $daftarPerusahaan = $terpilih
            ->groupBy('kd_perusahaan')
            ->map(fn($daftar) => $daftar->first())
            ->sortBy('nama_perusahaan', SORT_NATURAL | SORT_FLAG_CASE);

        foreach ($daftarPerusahaan as $kdPerusahaan => $contoh) {
            $grupPerKd[$kdPerusahaan] = [
                'kd_perusahaan'   => $kdPerusahaan,
                'nama_perusahaan' => $contoh['nama_perusahaan'] ?? '-',
                'kode_cabang'     => $contoh['kode_cabang'] ?? '',
                'baris'           => [],
            ];
        }

        $telusuri = function (Collection $daftar, int $tingkat, string $kdPerusahaan) use (&$telusuri, &$dikunjungi, &$grupPerKd, $anakPerInduk) {
            foreach ($daftar->sortBy('nama_jabatan', SORT_NATURAL | SORT_FLAG_CASE) as $jabatan) {
                if (isset($dikunjungi[$jabatan['kd_jabatan']])) {
                    continue;
                }

                $dikunjungi[$jabatan['kd_jabatan']] = true;
                $grupPerKd[$kdPerusahaan]['baris'][] = ['item' => $jabatan, 'tingkat' => $tingkat];

                $telusuri($anakPerInduk->get($jabatan['kd_jabatan'], collect()), $tingkat + 1, $kdPerusahaan);
            }
        };

        foreach (array_keys($grupPerKd) as $kdPerusahaan) {
            $telusuri($anakPerInduk->get('', collect())->where('kd_perusahaan', $kdPerusahaan), 0, $kdPerusahaan);
        }

        return array_values($grupPerKd);
    }

    // =====================================================================
    // KOLOM  [judul, lebar, paksa teks, fungsi nilai]
    // =====================================================================

    // Enam kolom pertama sama dengan template import sehingga hasil export bisa diimport lagi
    private function kolomDatar(Collection $semua, bool $kolomTambahan): array
    {
        $kodePerKd = $semua->pluck('kode', 'kd_jabatan');

        $kolom = [
            ['NAMA_PERUSAHAAN', 40, false, fn($j) => $j['nama_perusahaan'] ?? ''],
            ['KODE', 18, true, fn($j) => $j['kode']],
            ['NAMA_JABATAN', 40, false, fn($j) => $j['nama_jabatan']],
            ['KODE_LEVEL', 14, true, fn($j) => $j['kode_level'] ?? ''],
            ['KODE_ATASAN', 18, true, fn($j) => $j['kd_induk'] ? $kodePerKd->get($j['kd_induk'], '') : ''],
            ['KETERANGAN', 40, false, fn($j) => $j['keterangan'] ?? ''],
        ];

        if ($kolomTambahan) {
            $kolom[] = ['NAMA_LEVEL', 28, false, fn($j) => $j['nama_level'] ?? ''];
            $kolom[] = ['URUTAN_LEVEL', 14, false, fn($j) => $j['urutan_level']];
            $kolom[] = ['NAMA_ATASAN', 36, false, fn($j) => $j['nama_induk'] ?? ''];
            $kolom[] = ['JUMLAH_BAWAHAN', 16, false, fn($j) => $j['jumlah_bawahan']];
            $kolom[] = ['STATUS', 12, false, fn($j) => $j['status'] === 'AKTIF' ? 'AKTIF' : 'NONAKTIF'];
        }

        return $kolom;
    }

    private function kolomPohon(bool $kolomTambahan): array
    {
        $kolom = [
            ['NAMA_JABATAN', 52, false, fn($j, $t) => $j['nama_jabatan']],
            ['KODE', 18, true, fn($j, $t) => $j['kode']],
            ['TINGKAT', 10, false, fn($j, $t) => $t + 1],
            ['LEVEL', 30, false, fn($j, $t) => $j['nama_level'] ? $j['nama_level'] . ' (' . ($j['urutan_level'] ?? '-') . ')' : ''],
            ['ATASAN', 36, false, fn($j, $t) => $j['nama_induk'] ?? ''],
        ];

        if ($kolomTambahan) {
            $kolom[] = ['JUMLAH_BAWAHAN', 16, false, fn($j, $t) => $j['jumlah_bawahan']];
            $kolom[] = ['STATUS', 12, false, fn($j, $t) => $j['status'] === 'AKTIF' ? 'AKTIF' : 'NONAKTIF'];
            $kolom[] = ['KETERANGAN', 40, false, fn($j, $t) => $j['keterangan'] ?? ''];
        }

        return $kolom;
    }

    // =====================================================================
    // EXCEL
    // =====================================================================

    private function namaSheetAman(string $nama, array &$terpakai): string
    {
        $dasar    = mb_substr(trim(preg_replace('/[\\\\\/?*\[\]:]/', '-', $nama)) ?: 'SHEET', 0, 28);
        $kandidat = $dasar;
        $nomor    = 2;

        while (isset($terpakai[mb_strtolower($kandidat)])) {
            $kandidat = mb_substr($dasar, 0, 26) . '-' . $nomor++;
        }

        $terpakai[mb_strtolower($kandidat)] = true;

        return $kandidat;
    }

    // Semua teks ditulis sebagai string agar rumus ("=...") tidak dijalankan Excel
    private function tulisSel(Worksheet $sheet, int $kolom, int $baris, mixed $nilai): void
    {
        if ($nilai === null || $nilai === '') {
            return;
        }

        if (is_int($nilai) || is_float($nilai)) {
            $sheet->setCellValue([$kolom, $baris], $nilai);

            return;
        }

        $sheet->setCellValueExplicit([$kolom, $baris], (string) $nilai, DataType::TYPE_STRING);
    }

    private function gayaHeader(Worksheet $sheet, int $baris, int $jumlahKolom): void
    {
        $rentang = $sheet->getStyle([1, $baris, $jumlahKolom, $baris]);
        $rentang->getFont()->setBold(true);
        $rentang->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $rentang->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('93C5FD');
    }

    private function aturKolom(Worksheet $sheet, array $kolom): void
    {
        foreach ($kolom as $i => [$judul, $lebar, $teks]) {
            $huruf = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->getColumnDimension($huruf)->setWidth($lebar);

            if ($teks) {
                $sheet->getStyle("{$huruf}:{$huruf}")->getNumberFormat()->setFormatCode('@');
            }
        }
    }

    private function tulisTabel(Worksheet $sheet, array $kolom, array $baris, bool $indentasi): void
    {
        $this->aturKolom($sheet, $kolom);

        foreach ($kolom as $i => $k) {
            $this->tulisSel($sheet, $i + 1, 1, $k[0]);
        }

        $this->gayaHeader($sheet, 1, count($kolom));
        $sheet->freezePane('A2');

        $nomor = 2;

        foreach ($baris as $b) {
            foreach ($kolom as $i => $k) {
                $this->tulisSel($sheet, $i + 1, $nomor, $k[3]($b['item'], $b['tingkat']));
            }

            if ($b['item']['status'] !== 'AKTIF') {
                $sheet->getStyle([1, $nomor, count($kolom), $nomor])->getFont()->getColor()->setRGB('9CA3AF');
            }

            if ($indentasi) {
                $sheet->getStyle([1, $nomor])->getAlignment()->setIndent(min($b['tingkat'], 15));
            }

            $nomor++;
        }

        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
    }

    private function tulisSheetPohon(Worksheet $sheet, array $kolom, array $kelompok): void
    {
        $jumlahKolom = count($kolom);

        $this->aturKolom($sheet, $kolom);

        foreach ($kolom as $i => $k) {
            $this->tulisSel($sheet, $i + 1, 1, $k[0]);
        }

        $this->gayaHeader($sheet, 1, $jumlahKolom);
        $sheet->freezePane('A2');

        $nomor = 2;

        foreach ($kelompok as $grup) {
            $this->tulisSel($sheet, 1, $nomor, $grup['nama_perusahaan'] . ($grup['kode_cabang'] ? ' [' . $grup['kode_cabang'] . ']' : ''));
            $sheet->mergeCells([1, $nomor, $jumlahKolom, $nomor]);
            $sheet->getStyle([1, $nomor, $jumlahKolom, $nomor])->getFont()->setBold(true);
            $sheet->getStyle([1, $nomor, $jumlahKolom, $nomor])->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $nomor++;

            foreach ($grup['baris'] as $b) {
                foreach ($kolom as $i => $k) {
                    $this->tulisSel($sheet, $i + 1, $nomor, $k[3]($b['item'], $b['tingkat']));
                }

                $sheet->getStyle([1, $nomor])->getAlignment()->setIndent(min($b['tingkat'], 15));

                if ($b['item']['status'] !== 'AKTIF') {
                    $sheet->getStyle([1, $nomor, $jumlahKolom, $nomor])->getFont()->getColor()->setRGB('9CA3AF');
                }

                $nomor++;
            }
        }
    }

    private function tulisSheetInfo(Worksheet $sheet, array $opsi, string $labelFilter, int $jumlah, int $jumlahPerusahaan, int $jumlahNonaktif, string $userName): void
    {
        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(90);

        $baris = [
            ['EXPORT JABATAN', ''],
            ['Dicetak oleh', $userName],
            ['Waktu export', Carbon::now('Asia/Jakarta')->format('d-m-Y H:i')],
            ['Cakupan', self::LABEL_CAKUPAN[$opsi['cakupan']]],
        ];

        if ($labelFilter !== '') {
            $baris[] = ['Filter di layar', $labelFilter];
        }

        $baris[] = ['Bentuk file', self::LABEL_BENTUK[$opsi['bentuk']]];
        $baris[] = ['Jumlah jabatan', $jumlah];
        $baris[] = ['Jumlah perusahaan', $jumlahPerusahaan];
        $baris[] = ['Jabatan nonaktif', $opsi['tampil_nonaktif'] ? "Ikut diexport ({$jumlahNonaktif} jabatan, ditulis abu-abu)" : 'Tidak ikut'];
        $baris[] = ['', ''];
        $baris[] = ['Catatan', 'Enam kolom pertama pada bentuk daftar datar dan per perusahaan sama dengan template import. Saat diimport, kolom tambahan diabaikan dan jabatan nonaktif akan ditolak, jadi hapus baris nonaktif dari file lebih dulu.'];

        foreach ($baris as $i => [$label, $isi]) {
            $this->tulisSel($sheet, 1, $i + 1, $label);
            $this->tulisSel($sheet, 2, $i + 1, $isi);
        }

        $sheet->getStyle('A1:A' . count($baris))->getFont()->setBold(true);
        $sheet->getStyle('A1')->getFont()->setSize(14);
        $sheet->getStyle('B1:B' . count($baris))->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('B1:B' . count($baris))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    private function buatExcel(Collection $semua, Collection $terpilih, array $opsi, string $userName): string
    {
        $kelompok = $this->susunPohon($terpilih);
        $terpakai = ['info' => true];

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        if ($opsi['bentuk'] === 'datar') {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle('JABATAN');
            $terpakai['jabatan'] = true;

            $semuaBaris = array_merge(...array_map(fn($g) => $g['baris'], $kelompok));
            $this->tulisTabel($sheet, $this->kolomDatar($semua, $opsi['kolom_tambahan']), $semuaBaris, false);
        } elseif ($opsi['bentuk'] === 'per-perusahaan') {
            $kolom = $this->kolomDatar($semua, $opsi['kolom_tambahan']);

            foreach ($kelompok as $grup) {
                $sheet = $spreadsheet->createSheet();
                $sheet->setTitle($this->namaSheetAman($grup['kode_cabang'] ?: $grup['nama_perusahaan'], $terpakai));
                $this->tulisTabel($sheet, $kolom, $grup['baris'], false);
            }
        } else {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle('STRUKTUR');
            $terpakai['struktur'] = true;

            $this->tulisSheetPohon($sheet, $this->kolomPohon($opsi['kolom_tambahan']), $kelompok);
        }

        $jumlahNonaktif = $terpilih->where('status', '!=', 'AKTIF')->count();

        $info = $spreadsheet->createSheet();
        $info->setTitle('INFO');
        $this->tulisSheetInfo($info, $opsi, $opsi['label_filter'] ?? '', $terpilih->count(), count($kelompok), $jumlahNonaktif, $userName);

        $spreadsheet->setActiveSheetIndex(0);

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $isiFile = ob_get_clean();

        return $isiFile;
    }

    // =====================================================================
    // PDF
    // =====================================================================

    private function getLabelFilterJabatan(array $opsi, Collection $semua): string
    {
        $bagian = [self::LABEL_CAKUPAN[$opsi['cakupan']]];

        if ($opsi['cakupan'] === 'cabang') {
            $akar     = $semua->firstWhere('kd_jabatan', $opsi['kd_jabatan_akar']);
            $bagian[] = 'induk: ' . ($akar['nama_jabatan'] ?? $opsi['kd_jabatan_akar']);
        }

        if ($opsi['cakupan'] === 'tampilan' && ($opsi['label_filter'] ?? '') !== '') {
            $bagian[] = $opsi['label_filter'];
        }

        $bagian[] = $opsi['tampil_nonaktif'] ? 'termasuk yang nonaktif' : 'hanya yang aktif';

        return implode(', ', $bagian);
    }

    // Data untuk PDF. 'grup' dipakai bentuk per-perusahaan dan pohon, 'baris' (datar, nomor berlanjut) dipakai bentuk datar
    private function getDataExportJabatan(Collection $semua, Collection $terpilih, array $opsi, string $userName): array
    {
        $kelompok    = $this->susunPohon($terpilih);
        $nomorGlobal = 0;
        $barisDatar  = [];
        $daftarGrup  = [];

        foreach ($kelompok as $grup) {
            $daftarBaris = [];
            $jumlahAktif = 0;

            foreach ($grup['baris'] as $urutan => $b) {
                $jabatan = $b['item'];
                $aktif   = $jabatan['status'] === 'AKTIF';

                if ($aktif) {
                    $jumlahAktif++;
                }

                $nomorGlobal++;

                $baris = [
                    'no'              => $urutan + 1,
                    'nama_perusahaan' => $jabatan['nama_perusahaan'] ?? '-',
                    'kode'            => $jabatan['kode'],
                    'nama_jabatan'    => $jabatan['nama_jabatan'],
                    'level_jabatan'   => $jabatan['nama_level'] ? $jabatan['nama_level'] . ' (' . ($jabatan['urutan_level'] ?? '-') . ')' : '-',
                    'nama_induk'      => $jabatan['nama_induk'] ?? '-',
                    'bawahan'         => $jabatan['jumlah_bawahan'],
                    'keterangan'      => $jabatan['keterangan'] ?? '',
                    'status'          => $aktif ? 'Aktif' : 'Nonaktif',
                    'tingkat'         => $b['tingkat'],
                    'aktif'           => $aktif,
                ];

                $daftarBaris[] = $baris;
                $barisDatar[]  = ['no' => $nomorGlobal] + $baris;
            }

            $daftarGrup[] = [
                'nama_perusahaan' => $grup['nama_perusahaan'],
                'kode_cabang'     => $grup['kode_cabang'],
                'baris'           => $daftarBaris,
                'jumlah'          => count($daftarBaris),
                'aktif'           => $jumlahAktif,
                'nonaktif'        => count($daftarBaris) - $jumlahAktif,
            ];
        }

        $totalAktif = collect($barisDatar)->where('aktif', true)->count();

        return [
            'judul'          => 'DAFTAR JABATAN',
            'label_filter'   => $this->getLabelFilterJabatan($opsi, $semua),
            'dicetak'        => 'Dicetak oleh ' . $userName . ' pada ' . Carbon::now('Asia/Jakarta')->format('d-m-Y H:i'),
            'bentuk'         => $opsi['bentuk'],
            'kolom_tambahan' => $opsi['kolom_tambahan'],
            'grup'           => $daftarGrup,
            'baris'          => $barisDatar,
            'total_jabatan'  => count($barisDatar),
            'aktif'          => $totalAktif,
            'nonaktif'       => count($barisDatar) - $totalAktif,
            'tanda_tangan'   => $this->getTandaTanganJabatan($userName),
        ];
    }

    // Isi kolom tanda tangan laporan jabatan. Kosongkan array jika tidak perlu TTD.
    // Contoh: [['peran' => 'Dibuat oleh', 'nama' => $userName], ['peran' => 'Mengetahui', 'nama' => 'KEPALA HRD']]
    private function getTandaTanganJabatan(string $userName): array
    {
        $daftarTandaTangan = [];

        return $daftarTandaTangan;
    }

    private function buatPdf(Collection $semua, Collection $terpilih, array $opsi, string $userName): string
    {
        $data = $this->getDataExportJabatan($semua, $terpilih, $opsi, $userName);

        $pdf = Pdf::loadView('export.jabatan.jabatan-' . $opsi['bentuk'], ['data' => $data])->setPaper('a4', 'landscape');

        $isiFile = $pdf->output();

        return $isiFile;
    }

    // =====================================================================
    // PINTU MASUK
    // =====================================================================

    private function siapkanOpsi(array $opsi): array
    {
        return $opsi + [
            'kd_jabatan'      => [],
            'kd_perusahaan'   => [],
            'kd_jabatan_akar' => null,
            'sertakan_akar'   => true,
            'tampil_nonaktif' => true,
            'kolom_tambahan'  => true,
            'label_filter'    => '',
        ];
    }

    private function namaFileJabatan(array $opsi, string $ekstensi): string
    {
        $namaDasar = ['tampilan' => 'tampilan', 'semua' => 'semua', 'perusahaan' => 'per-perusahaan', 'cabang' => 'per-cabang'][$opsi['cakupan']];

        return 'jabatan-' . $namaDasar . '-' . Carbon::now('Asia/Jakarta')->format('Ymd-Hi') . '.' . $ekstensi;
    }

    private function ambilData(array $opsi): array
    {
        $semua    = collect($this->jabatanService->getAllJabatan(null));
        $terpilih = $this->pilihBaris($semua, $opsi);

        if ($terpilih->isEmpty()) {
            throw new InvalidArgumentException('Tidak ada jabatan yang cocok dengan pilihan export');
        }

        return [$semua, $terpilih];
    }

    public function getExportExcelJabatan(array $opsi, string $userName): array
    {
        $opsi               = $this->siapkanOpsi($opsi);
        [$semua, $terpilih] = $this->ambilData($opsi);

        return [
            'isi'    => $this->buatExcel($semua, $terpilih, $opsi, $userName),
            'nama'   => $this->namaFileJabatan($opsi, 'xlsx'),
            'jumlah' => $terpilih->count(),
        ];
    }

    public function getExportPdfJabatan(array $opsi, string $userName): array
    {
        $opsi               = $this->siapkanOpsi($opsi);
        [$semua, $terpilih] = $this->ambilData($opsi);

        return [
            'isi'    => $this->buatPdf($semua, $terpilih, $opsi, $userName),
            'nama'   => $this->namaFileJabatan($opsi, 'pdf'),
            'jumlah' => $terpilih->count(),
        ];
    }
}
