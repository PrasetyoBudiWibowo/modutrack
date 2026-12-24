<?php

namespace App\Service\Concerns;

/**
 * Aturan profil dan identitas karyawan. Dipakai bersama oleh pembuatan karyawan
 * dan perubahan data pribadi, supaya aturannya tidak ada dua versi.
 *
 * Kelas pemakai harus juga memakai RunsInTransaction, NormalizesText, dan PeriodeKaryawan.
 *
 * @method void pastikan(mixed $kondisi, string $pesan, int $kode = 422)
 * @method array bersihkanTeks(array $d, array $biasa, array $kapital = [])
 * @method bool tanggalValid(?string $tgl)
 * @method string hariIni()
 */
trait DataPribadiKaryawan
{
    protected function kolomProfil(): array
    {
        return ['jenis_kelamin', 'tempat_lahir', 'tgl_lahir', 'agama', 'status_pernikahan', 'golongan_darah', 'kewarganegaraan', 'email_pribadi'];
    }

    protected function kolomIdentitas(): array
    {
        return ['no_ktp', 'no_kk', 'no_npwp', 'no_bpjs_kesehatan', 'no_bpjs_ketenagakerjaan', 'no_paspor', 'masa_berlaku_paspor'];
    }

    /** Kolom identitas yang disimpan terenkripsi dan harus disamarkan di riwayat dan tampilan. */
    protected function kolomIdentitasRahasia(): array
    {
        return ['no_ktp', 'no_kk', 'no_npwp', 'no_bpjs_kesehatan', 'no_bpjs_ketenagakerjaan', 'no_paspor'];
    }

    protected function bersihkanProfilIdentitas(array $d): array
    {
        $d = $this->bersihkanTeks(
            $d,
            ['agama', 'status_pernikahan', 'email_pribadi', 'no_paspor'],
            ['tempat_lahir', 'kewarganegaraan', 'golongan_darah'],
        );

        if (isset($d['no_paspor'])) {
            $d['no_paspor'] = mb_strtoupper($d['no_paspor'], 'UTF-8');
        }

        // Tulisan lama "INDONESIA" (mis. dari berkas impor) disamakan menjadi WNI
        if (($d['kewarganegaraan'] ?? null) === 'INDONESIA') {
            $d['kewarganegaraan'] = 'WNI';
        }

        return $d;
    }

    protected function validasiProfil(array $d): void
    {
        if (!empty($d['jenis_kelamin'])) {
            $this->pastikan(in_array($d['jenis_kelamin'], ['L', 'P'], true), 'Jenis kelamin harus L atau P');
        }

        if (!empty($d['golongan_darah'])) {
            $this->pastikan(in_array($d['golongan_darah'], ['A', 'B', 'AB', 'O'], true), 'Golongan darah harus A, B, AB, atau O');
        }

        if (!empty($d['tgl_lahir'])) {
            $this->pastikan($this->tanggalValid($d['tgl_lahir']), 'Tanggal lahir tidak valid');
            $this->pastikan($d['tgl_lahir'] <= $this->hariIni(), 'Tanggal lahir tidak boleh di masa depan');
        }

        if (!empty($d['kewarganegaraan'])) {
            $this->pastikan(in_array($d['kewarganegaraan'], ['WNI', 'WNA'], true), 'Kewarganegaraan harus WNI atau WNA');
        }

        if (!empty($d['email_pribadi'])) {
            $this->pastikan(filter_var($d['email_pribadi'], FILTER_VALIDATE_EMAIL) !== false, 'Email pribadi tidak valid');
        }
    }

    /** Nomor yang sudah disamarkan (berisi *) tidak boleh ikut disimpan menimpa nilai asli. */
    protected function tolakSamaran(mixed $nilai): void
    {
        if (is_string($nilai)) {
            $this->pastikan(
                !str_contains($nilai, '*'),
                'Nomor yang disamarkan tidak dapat disimpan. Kirim hanya kolom yang benar-benar diubah',
            );
        }
    }

    protected function angka(?string $nilai, array $panjang, string $pesan): ?string
    {
        $mentah = trim((string) $nilai);

        if ($mentah === '') {
            return null;
        }

        $digit = preg_replace('/\D/', '', $mentah);

        $this->pastikan($digit !== '' && in_array(strlen($digit), $panjang, true), $pesan);

        return $digit;
    }

    /**
     * Seperti angka(), tetapi tanpa batas panjang tertentu: dipakai untuk nomor yang formatnya bisa berubah
     * (mis. NPWP). Yang disimpan hanya digitnya; titik, strip, dan spasi dibuang.
     */
    protected function angkaBebas(?string $nilai, string $pesan): ?string
    {
        $mentah = trim((string) $nilai);

        if ($mentah === '') {
            return null;
        }

        $digit = preg_replace('/\D/', '', $mentah);

        $this->pastikan($digit !== '', $pesan);

        return $digit;
    }

    /** HMAC dengan kunci aplikasi: dipakai hanya untuk mencegah KTP ganda, bukan untuk ditampilkan. */
    protected function hashKtp(string $ktp): string
    {
        return hash_hmac('sha256', $ktp, (string) config('app.key'));
    }

    /**
     * @param bool $izinkanKosong true pada perubahan: kolom yang dikirim kosong berarti "hapus nilainya".
     *                            false pada pembuatan: kolom kosong diabaikan.
     * @return array<string,mixed> kolom identitas yang siap disimpan
     */
    protected function olahIdentitas(array $d, bool $izinkanKosong = false): array
    {
        foreach ($this->kolomIdentitasRahasia() as $k) {
            $this->tolakSamaran($d[$k] ?? null);
        }

        $o      = [];
        $kosong = fn(string $k): bool => $izinkanKosong && array_key_exists($k, $d) && trim((string) $d[$k]) === '';

        $ktp = $this->angka($d['no_ktp'] ?? null, [16], 'Nomor KTP harus 16 digit');
        if ($ktp !== null) {
            $o['no_ktp']      = $ktp;
            $o['no_ktp_hash'] = $this->hashKtp($ktp);
        } elseif ($kosong('no_ktp')) {
            $o['no_ktp']      = null;
            $o['no_ktp_hash'] = null;
        }

        $kk = $this->angka($d['no_kk'] ?? null, [16], 'Nomor KK harus 16 digit');
        if ($kk !== null) {
            $o['no_kk'] = $kk;
        } elseif ($kosong('no_kk')) {
            $o['no_kk'] = null;
        }

        $npwp = $this->angkaBebas($d['no_npwp'] ?? null, 'NPWP harus berisi angka');
        if ($npwp !== null) {
            $o['no_npwp'] = $npwp;
        } elseif ($kosong('no_npwp')) {
            $o['no_npwp'] = null;
        }

        foreach (['no_bpjs_kesehatan' => 'BPJS Kesehatan', 'no_bpjs_ketenagakerjaan' => 'BPJS Ketenagakerjaan'] as $kolom => $nama) {
            $v = preg_replace('/\D/', '', (string) ($d[$kolom] ?? ''));

            if ($v !== '') {
                $this->pastikan(strlen($v) >= 8 && strlen($v) <= 20, "Nomor $nama tidak valid");
                $o[$kolom] = $v;
            } elseif ($kosong($kolom)) {
                $o[$kolom] = null;
            }
        }

        if (!empty($d['no_paspor'])) {
            $this->pastikan(preg_match('/^[A-Z0-9]{6,12}$/', $d['no_paspor']) === 1, 'Nomor paspor tidak valid');
            $o['no_paspor'] = $d['no_paspor'];
        } elseif ($kosong('no_paspor')) {
            $o['no_paspor'] = null;
        }

        if (!empty($d['masa_berlaku_paspor'])) {
            $this->pastikan($this->tanggalValid($d['masa_berlaku_paspor']), 'Masa berlaku paspor tidak valid');
            $o['masa_berlaku_paspor'] = $d['masa_berlaku_paspor'];
        } elseif ($kosong('masa_berlaku_paspor')) {
            $o['masa_berlaku_paspor'] = null;
        }

        return $o;
    }

    /** Menyamarkan kolom rahasia identitas untuk riwayat. Kolom lain dibiarkan. */
    protected function samarkanIdentitas(?array $nilai): ?array
    {
        if ($nilai === null) {
            return null;
        }

        foreach ($this->kolomIdentitasRahasia() as $k) {
            if (isset($nilai[$k]) && is_string($nilai[$k])) {
                $nilai[$k] = $this->samarkan($nilai[$k]);
            }
        }

        return $nilai;
    }
}
