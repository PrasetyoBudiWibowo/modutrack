<?php

namespace App\Service;

use App\Models\RiwayatPassword;
use App\Models\tbl_user;
use App\Service\Concerns\GeneratesAuditData;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class KebijakanPasswordService
{
    use GeneratesAuditData;

    private const MIN_KARAKTER_TERENDAH = 8;

    private const MAKS_KARAKTER_PASSWORD = 72;

    public function __construct(private PengaturanKeamananService $pengaturanKeamanan) {}

    public function getKebijakanPassword(): array
    {
        $minKarakter = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_min_karakter');
        $minKarakter = min(max($minKarakter, self::MIN_KARAKTER_TERENDAH), self::MAKS_KARAKTER_PASSWORD);

        $kebijakan = [
            'min_karakter'            => $minKarakter,
            'maks_karakter'           => self::MAKS_KARAKTER_PASSWORD,
            'wajib_huruf_besar_kecil' => $this->pengaturanKeamanan->getNilaiYaTidakPengaturanKeamanan('sandi_wajib_huruf_besar_kecil'),
            'wajib_angka'             => $this->pengaturanKeamanan->getNilaiYaTidakPengaturanKeamanan('sandi_wajib_angka'),
            'wajib_simbol'            => $this->pengaturanKeamanan->getNilaiYaTidakPengaturanKeamanan('sandi_wajib_simbol'),
        ];

        return $kebijakan;
    }

    public function getDataKebijakanPassword(): array
    {
        $hasil = [
            'status'  => true,
            'message' => 'Kebijakan password',
            'data'    => $this->getKebijakanPassword(),
        ];

        return $hasil;
    }

    public function getPesanKebijakanPassword(array $kebijakan): array
    {
        $pesanKebijakan = [
            'password.min'     => 'Password minimal ' . $kebijakan['min_karakter'] . ' karakter',
            'password.mixed'   => 'Password harus mengandung huruf besar dan huruf kecil',
            'password.numbers' => 'Password harus mengandung angka',
            'password.symbols' => 'Password harus mengandung karakter khusus',
        ];

        return $pesanKebijakan;
    }

    public function cekKebijakanPassword(string $password, string $userName): ?string
    {
        $pesanError = null;

        $kebijakan      = $this->getKebijakanPassword();
        $aturanPassword = Password::min($kebijakan['min_karakter']);

        if ($kebijakan['wajib_huruf_besar_kecil']) {
            $aturanPassword = $aturanPassword->mixedCase();
        }

        if ($kebijakan['wajib_angka']) {
            $aturanPassword = $aturanPassword->numbers();
        }

        if ($kebijakan['wajib_simbol']) {
            $aturanPassword = $aturanPassword->symbols();
        }

        $validator = Validator::make(['password' => $password], [
            'password' => ['required', 'string', 'max:' . $kebijakan['maks_karakter'], $aturanPassword],
        ], $this->getPesanKebijakanPassword($kebijakan));

        if ($validator->fails()) {
            $pesanError = $validator->errors()->first();

            return $pesanError;
        }

        $namaTanpaSpasi = str_replace(' ', '', strtoupper($userName));
        $passwordBesar  = strtoupper($password);

        $samaDenganNama = $namaTanpaSpasi !== '' && (
            $passwordBesar === $namaTanpaSpasi
            || (strlen($namaTanpaSpasi) >= 4 && str_contains($passwordBesar, $namaTanpaSpasi))
        );

        if ($samaDenganNama) {
            $pesanError = 'Password tidak boleh sama dengan atau mengandung user name';
        }

        return $pesanError;
    }

    public function cekPasswordPernahDipakai(tbl_user $user, string $passwordBaru): bool
    {
        $jumlahRiwayat = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_riwayat_jumlah');

        if ($jumlahRiwayat <= 0) {
            return false;
        }

        $pernahDipakai = Hash::check($passwordBaru, $user->password);

        if (!$pernahDipakai) {
            $hashRiwayat = RiwayatPassword::where('kd_user', $user->kd_user)
                ->orderByDesc('id_riwayat_password')
                ->limit($jumlahRiwayat)
                ->pluck('password_hash');

            foreach ($hashRiwayat as $hashLama) {
                if (Hash::check($passwordBaru, $hashLama)) {
                    $pernahDipakai = true;
                    break;
                }
            }
        }

        return $pernahDipakai;
    }

    public function createRiwayatPassword(string $kdUser, string $hashPassword, string $alasan, string $namaPelaku): void
    {
        RiwayatPassword::create([
            'kd_user'       => $kdUser,
            'password_hash' => $hashPassword,
            'alasan'        => $alasan,
        ] + $this->auditFieldsBaru($namaPelaku) + $this->deviceFields());

        $this->hapusRiwayatPasswordKelebihan($kdUser);
    }

    public function getBatasSimpanRiwayatPassword(): int
    {
        $jumlahSimpan = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_riwayat_simpan');
        $jumlahCek    = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_riwayat_jumlah');

        // Riwayat yang disimpan tidak boleh lebih sedikit dari yang dipakai untuk pengecekan
        $batasSimpan = max($jumlahSimpan, $jumlahCek);

        return $batasSimpan;
    }

    public function hapusRiwayatPasswordKelebihan(string $kdUser): int
    {
        $batasSimpan = $this->getBatasSimpanRiwayatPassword();

        $idDipertahankan = RiwayatPassword::where('kd_user', $kdUser)
            ->orderByDesc('id_riwayat_password')
            ->limit($batasSimpan)
            ->pluck('id_riwayat_password');

        $jumlahDihapus = RiwayatPassword::where('kd_user', $kdUser)
            ->whereNotIn('id_riwayat_password', $idDipertahankan)
            ->delete();

        return $jumlahDihapus;
    }

    public function hapusRiwayatPasswordKelebihanSemuaUser(): int
    {
        $batasSimpan = $this->getBatasSimpanRiwayatPassword();

        $jumlahDihapus = DB::delete(
            'DELETE FROM riwayat_password WHERE id_riwayat_password IN ('
                . 'SELECT id_riwayat_password FROM ('
                . 'SELECT id_riwayat_password, ROW_NUMBER() OVER (PARTITION BY kd_user ORDER BY id_riwayat_password DESC) AS urutan '
                . 'FROM riwayat_password) AS riwayat_urut WHERE riwayat_urut.urutan > ?)',
            [$batasSimpan]
        );

        return $jumlahDihapus;
    }

    public function getTglKadaluarsaPassword(): ?string
    {
        $batasHari = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_kadaluarsa_hari');

        $tglKadaluarsa = $batasHari > 0
            ? now('Asia/Jakarta')->addDays($batasHari)->toDateString()
            : null;

        return $tglKadaluarsa;
    }

    public function cekPasswordKadaluarsa(tbl_user $user): bool
    {
        $batasHari = $this->pengaturanKeamanan->getNilaiAngkaPengaturanKeamanan('sandi_kadaluarsa_hari');
        $kadaluarsa = false;

        if ($batasHari > 0 && $user->tgl_kadaluarsa_password) {
            $tglKadaluarsa = Carbon::parse($user->tgl_kadaluarsa_password)->toDateString();
            $kadaluarsa    = now('Asia/Jakarta')->toDateString() > $tglKadaluarsa;
        }

        return $kadaluarsa;
    }

    public function getPasswordAcak(): string
    {
        $hurufBesar = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $hurufKecil = 'abcdefghijkmnpqrstuvwxyz';
        $angka      = '23456789';
        $simbol     = '@#$%&*!?';
        $semua      = $hurufBesar . $hurufKecil . $angka . $simbol;

        $karakter = [
            $hurufBesar[random_int(0, strlen($hurufBesar) - 1)],
            $hurufKecil[random_int(0, strlen($hurufKecil) - 1)],
            $angka[random_int(0, strlen($angka) - 1)],
            $simbol[random_int(0, strlen($simbol) - 1)],
        ];

        $panjangPassword = max(12, $this->getKebijakanPassword()['min_karakter']);

        while (count($karakter) < $panjangPassword) {
            $karakter[] = $semua[random_int(0, strlen($semua) - 1)];
        }

        for ($i = count($karakter) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$karakter[$i], $karakter[$j]] = [$karakter[$j], $karakter[$i]];
        }

        $passwordAcak = implode('', $karakter);

        return $passwordAcak;
    }
}
