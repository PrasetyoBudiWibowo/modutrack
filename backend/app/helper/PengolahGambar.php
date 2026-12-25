<?php

namespace App\Helper;

class PengolahGambar
{
    public const MIME_JPEG = 'image/jpeg';
    public const MIME_PNG  = 'image/png';

    private const MAKS_PIKSEL = 36_000_000;

    /**
     * @return array{mime:string,ekstensi:string,utama:string,kecil:string}  isi file hasil olahan (biner)
     */
    public static function olah(string $lokasi, int $sisiUtama = 1024, int $sisiKecil = 256): array
    {
        if (!extension_loaded('gd')) {
            throw new \DomainException('Ekstensi GD belum aktif di server, foto tidak bisa diproses', 500);
        }

        $info = is_file($lokasi) ? @getimagesize($lokasi) : false;

        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new \DomainException('File harus berupa gambar JPG atau PNG yang valid');
        }

        [$lebar, $tinggi] = $info;

        if ($lebar < 1 || $tinggi < 1) {
            throw new \DomainException('File gambar tidak valid');
        }

        if ($lebar * $tinggi > self::MAKS_PIKSEL) {
            throw new \DomainException('Resolusi foto terlalu besar. Perkecil dulu fotonya, lalu coba lagi');
        }

        self::pastikanMemoriCukup($lebar, $tinggi);

        $jpeg = $info[2] === IMAGETYPE_JPEG;

        $gambar = $jpeg ? @imagecreatefromjpeg($lokasi) : @imagecreatefrompng($lokasi);

        if ($gambar === false) {
            throw new \DomainException('File gambar rusak atau tidak bisa dibaca');
        }

        if ($jpeg) {
            $gambar = self::luruskan($gambar, $lokasi);
        }

        $utama = self::perkecil($gambar, $sisiUtama, !$jpeg);
        $kecil = self::perkecil($utama, $sisiKecil, !$jpeg);

        return [
            'mime'     => $jpeg ? self::MIME_JPEG : self::MIME_PNG,
            'ekstensi' => $jpeg ? 'jpg' : 'png',
            'utama'    => self::tulis($utama, $jpeg),
            'kecil'    => self::tulis($kecil, $jpeg),
        ];
    }

    private static function pastikanMemoriCukup(int $lebar, int $tinggi): void
    {
        $batas = self::byte((string) ini_get('memory_limit'));

        if ($batas < 0) {
            return;   // tanpa batas
        }

        $butuh = $lebar * $tinggi * 5 + 32 * 1024 * 1024;

        if ($butuh > $batas - memory_get_usage()) {
            throw new \DomainException('Resolusi foto terlalu besar untuk diproses. Perkecil dulu fotonya, lalu coba lagi');
        }
    }

    private static function byte(string $nilai): int
    {
        $nilai = trim($nilai);

        if ($nilai === '' || $nilai === '-1') {
            return -1;
        }

        $angka = (int) $nilai;

        return match (strtolower(substr($nilai, -1))) {
            'g'     => $angka * 1024 ** 3,
            'm'     => $angka * 1024 ** 2,
            'k'     => $angka * 1024,
            default => $angka,
        };
    }

    private static function luruskan(\GdImage $gambar, string $lokasi): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $gambar;
        }

        $exif   = @exif_read_data($lokasi);
        $arah   = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $putar  = match ($arah) {
            3, 4    => 180,
            5, 6    => -90,
            7, 8    => 90,
            default => 0,
        };
        $cermin = in_array($arah, [2, 4, 5, 7], true);

        if ($cermin) {
            imageflip($gambar, IMG_FLIP_HORIZONTAL);
        }

        if ($putar !== 0) {
            $hasil = imagerotate($gambar, $putar, 0);

            if ($hasil !== false) {
                return $hasil;
            }
        }

        return $gambar;
    }

    private static function perkecil(\GdImage $gambar, int $sisi, bool $pertahankanTransparansi): \GdImage
    {
        $lebar  = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $skala  = min(1, $sisi / max($lebar, $tinggi));

        $baruL = max(1, (int) round($lebar * $skala));
        $baruT = max(1, (int) round($tinggi * $skala));

        $hasil = imagecreatetruecolor($baruL, $baruT);

        if ($pertahankanTransparansi) {
            imagealphablending($hasil, false);
            imagesavealpha($hasil, true);
            imagefill($hasil, 0, 0, imagecolorallocatealpha($hasil, 0, 0, 0, 127));
        } else {
            imagefill($hasil, 0, 0, imagecolorallocate($hasil, 255, 255, 255));
        }

        imagecopyresampled($hasil, $gambar, 0, 0, 0, 0, $baruL, $baruT, $lebar, $tinggi);

        return $hasil;
    }

    private static function tulis(\GdImage $gambar, bool $jpeg): string
    {
        ob_start();

        $ok = $jpeg ? imagejpeg($gambar, null, 85) : imagepng($gambar, null, 6);

        $isi = (string) ob_get_clean();

        if (!$ok || $isi === '') {
            throw new \DomainException('Foto gagal diproses', 500);
        }

        return $isi;
    }
}
