<?php

namespace App\Service;

use App\Service\Concerns\PeriodeKaryawan;
use Illuminate\Support\Facades\DB;

/** Pembacaan data karyawan untuk halaman web (daftar, detail, riwayat perubahan, opsi form). */
class KaryawanQueryService
{
    use PeriodeKaryawan;

    public function __construct(private BerkasKaryawanService $berkas) {}

    private function dasar()
    {
        return DB::table('master_karyawan as k')
            ->leftJoin('master_perusahaan as p', 'p.kd_perusahaan', '=', 'k.kd_perusahaan')
            ->leftJoin('master_divisi as dv', 'dv.kd_divisi', '=', 'k.kd_divisi')
            ->leftJoin('master_departemen as dp', 'dp.kd_departemen', '=', 'k.kd_departemen')
            ->leftJoin('master_jabatan as j', 'j.kd_jabatan', '=', 'k.kd_jabatan')
            ->leftJoin('master_karyawan as a', 'a.kd_karyawan', '=', 'k.kd_atasan')
            ->leftJoin('master_jenis_kontrak as jk', 'jk.kd_jenis_kontrak', '=', 'k.kd_jenis_kontrak')
            ->where('k.status', 'AKTIF');
    }

    private function kolomRingkas(): array
    {
        return [
            'k.kd_karyawan',
            'k.nomor_induk',
            'k.nama_lengkap',
            'k.nama_panggilan',
            'k.no_hp',
            'k.status_kerja',
            'k.tgl_masuk_pertama',
            'k.tgl_mulai_kontrak',
            'k.tgl_akhir_kontrak',
            'p.nama as perusahaan',
            'dv.nama_divisi as divisi',
            'dp.nama_departemen as departemen',
            'j.nama_jabatan as jabatan',
            'a.nama_lengkap as atasan',
            'jk.nama as jenis_kontrak',
        ];
    }

    /**
     * @param array{q?:string,kd_perusahaan?:string,status_kerja?:string,kd_jenis_kontrak?:string,kontrak_berakhir_dalam?:int,page?:int,per_page?:int} $f
     */
    public function daftar(array $f): array
    {
        $q = $this->dasar()
            ->select($this->kolomRingkas())
            ->selectRaw('(k.kd_user IS NOT NULL) as punya_akun');

        if (!empty($f['q'])) {
            $kata = '%' . addcslashes(mb_strtolower(trim($f['q'])), '%_\\') . '%';
            $q->where(fn($w) => $w->whereRaw('LOWER(k.nama_lengkap) LIKE ?', [$kata])
                ->orWhereRaw('LOWER(k.nomor_induk) LIKE ?', [$kata]));
        }

        if (!empty($f['kd_perusahaan'])) {
            $q->where('k.kd_perusahaan', $f['kd_perusahaan']);
        }

        if (!empty($f['status_kerja'])) {
            $q->where('k.status_kerja', $f['status_kerja']);
        }

        if (!empty($f['kd_jenis_kontrak'])) {
            $q->where('k.kd_jenis_kontrak', $f['kd_jenis_kontrak']);
        }

        if (!empty($f['kontrak_berakhir_dalam'])) {
            $hariIni = $this->hariIni();
            $q->whereBetween('k.tgl_akhir_kontrak', [$hariIni, $this->geser($hariIni, (int) $f['kontrak_berakhir_dalam'])]);
        }

        $perPage = min(max((int) ($f['per_page'] ?? 20), 1), 100);
        $hal     = $q->orderBy('k.nama_lengkap')->orderBy('k.kd_karyawan')
            ->paginate($perPage, ['*'], 'page', max((int) ($f['page'] ?? 1), 1));

        $items      = $hal->items();
        $kdKaryawan = array_map(fn($r) => $r->kd_karyawan, $items);
        $foto       = $this->berkas->fotoKecilBanyak($kdKaryawan);

        // foto akun (img_user) didahulukan; bila tidak ada, dipakai foto berkas karyawan
        $fotoAkun = DB::table('master_karyawan as k')
            ->join('tbl_user as u', 'u.kd_user', '=', 'k.kd_user')
            ->whereIn('k.kd_karyawan', $kdKaryawan)
            ->whereNotNull('u.img_user')
            ->whereNotNull('u.format_img_user')
            ->get(['k.kd_karyawan', 'u.img_user', 'u.format_img_user'])
            ->mapWithKeys(fn($r) => [
                $r->kd_karyawan => asset('storage/user-photos/' . $r->img_user . '.' . $r->format_img_user),
            ])
            ->all();

        foreach ($items as $r) {
            $r->foto_url = $fotoAkun[$r->kd_karyawan] ?? $foto[$r->kd_karyawan] ?? null;
        }

        return [
            'data'      => $items,
            'total'     => $hal->total(),
            'page'      => $hal->currentPage(),
            'per_page'  => $hal->perPage(),
            'last_page' => $hal->lastPage(),
        ];
    }

    public function detail(string $kd): ?array
    {
        $umum = $this->dasar()
            ->where('k.kd_karyawan', $kd)
            ->select($this->kolomRingkas())
            ->addSelect([
                'k.gelar_depan',
                'k.gelar_belakang',
                'k.keterangan',
                'k.kd_perusahaan',
                'k.kd_divisi',
                'k.kd_departemen',
                'k.kd_jabatan',
                'k.kd_atasan',
                'k.kd_jenis_kontrak',
                'k.kd_kontrak_terbaru',
                'k.tgl_sinkron_terakhir',
            ])
            ->selectRaw('(k.kd_user IS NOT NULL) as punya_akun')
            ->first();

        if (!$umum) {
            return null;
        }

        $profil = DB::table('karyawan_profil')
            ->where('kd_karyawan', $kd)
            ->first(['jenis_kelamin', 'tempat_lahir', 'tgl_lahir', 'agama', 'status_pernikahan', 'golongan_darah', 'kewarganegaraan', 'email_pribadi']);

        return ['umum' => $umum, 'profil' => $profil];
    }

    public function riwayatPerubahan(string $kd, ?string $bagian, int $page = 1, int $perPage = 50): array
    {
        $q = DB::table('riwayat_karyawan as r')
            ->join('master_jenis_riwayat_karyawan as jr', 'jr.kd_jenis_riwayat', '=', 'r.kd_jenis_riwayat')
            ->where('r.kd_karyawan', $kd)
            ->when($bagian, fn($w) => $w->where('r.bagian', $bagian))
            ->select([
                'r.kd_riwayat_karyawan',
                'r.bagian',
                'r.kd_rujukan',
                'jr.kode as kode_jenis',
                'jr.nama as jenis',
                'r.nilai_lama',
                'r.nilai_baru',
                'r.tgl_berlaku',
                'r.alasan',
                'r.user_input',
                'r.tgl_input',
                'r.waktu_input'
            ])
            ->orderByDesc('r.tgl_input')->orderByDesc('r.waktu_input')->orderByDesc('r.kd_riwayat_karyawan');

        $hal = $q->paginate(min(max($perPage, 1), 100), ['*'], 'page', max($page, 1));

        $data = collect($hal->items())->map(function ($r) {
            $r->nilai_lama = $r->nilai_lama !== null ? json_decode($r->nilai_lama, true) : null;
            $r->nilai_baru = $r->nilai_baru !== null ? json_decode($r->nilai_baru, true) : null;

            return $r;
        })->all();

        return ['data' => $data, 'total' => $hal->total(), 'page' => $hal->currentPage(), 'per_page' => $hal->perPage(), 'last_page' => $hal->lastPage()];
    }

    public function opsi(): array
    {
        $aktif = fn(string $tabel, array $kolom, string $urut) => DB::table($tabel)->where('status', 'AKTIF')->orderBy($urut)->get($kolom);

        return [
            'perusahaan'      => $aktif('master_perusahaan', ['kd_perusahaan', 'nama'], 'nama'),
            'jenis_kontrak'   => DB::table('master_jenis_kontrak')->where('status', 'AKTIF')->orderBy('nama')
                ->get(['kd_jenis_kontrak', 'kode', 'nama', 'wajib_tanggal', 'wajib_dokumen']),
            'jenis_penempatan' => $aktif('master_jenis_penempatan', ['kd_jenis_penempatan', 'kode', 'nama'], 'nama'),
            'alasan_keluar'   => DB::table('master_alasan_keluar')->where('status', 'AKTIF')->orderBy('nama')
                ->get(['kd_alasan_keluar', 'kode', 'nama', 'bisa_dipekerjakan_lagi']),
        ];
    }

    public function opsiStruktur(string $kdPerusahaan): array
    {
        return [
            'divisi'      => DB::table('master_divisi')->where('kd_perusahaan', $kdPerusahaan)->where('status', 'AKTIF')
                ->orderBy('nama_divisi')->get(['kd_divisi', 'nama_divisi']),
            'departemen'  => DB::table('master_departemen')->where('kd_perusahaan', $kdPerusahaan)->where('status', 'AKTIF')
                ->orderBy('nama_departemen')->get(['kd_departemen', 'kd_divisi', 'nama_departemen']),
            'jabatan'     => DB::table('master_jabatan as j')
                ->leftJoin('master_departemen as d', 'd.kd_departemen', '=', 'j.kd_departemen')
                ->where('j.kd_perusahaan', $kdPerusahaan)->where('j.status', 'AKTIF')
                ->orderBy('j.nama_jabatan')->get(['j.kd_jabatan', 'j.nama_jabatan', 'j.kd_departemen', 'd.kd_divisi']),
        ];
    }

    public function opsiAtasan(string $kdKaryawan, string $cari): array
    {
        $kata = '%' . addcslashes(mb_strtolower(trim($cari)), '%_\\') . '%';

        return DB::table('master_karyawan as k')
            ->leftJoin('master_jabatan as j', 'j.kd_jabatan', '=', 'k.kd_jabatan')
            ->where('k.status', 'AKTIF')
            ->where('k.kd_karyawan', '!=', $kdKaryawan)
            ->where(fn($w) => $w->whereNull('k.status_kerja')->orWhere('k.status_kerja', '!=', 'KELUAR'))
            ->where(fn($w) => $w->whereRaw('LOWER(k.nama_lengkap) LIKE ?', [$kata])->orWhereRaw('LOWER(k.nomor_induk) LIKE ?', [$kata]))
            ->orderBy('k.nama_lengkap')
            ->limit(20)
            ->get(['k.kd_karyawan', 'k.nomor_induk', 'k.nama_lengkap', 'j.nama_jabatan as jabatan'])
            ->all();
    }
}
