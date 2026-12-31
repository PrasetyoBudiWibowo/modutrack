<?php

namespace App\Helper;

/**
 * Platform tempat akun dipakai: web atau android.
 * Platform ditentukan saat login lewat header X-Platform (tanpa header = web) dan
 * disimpan sebagai nama token, sehingga setiap permintaan berikutnya membawa platformnya.
 */
class PlatformAkses
{
    public const WEB     = 'web';
    public const ANDROID = 'android';
    public const SEMUA   = [self::WEB, self::ANDROID];

    public static function dariHeader(?string $nilai): ?string
    {
        $nilai = strtolower(trim((string) $nilai));

        if ($nilai === '') {
            return self::WEB;
        }

        return in_array($nilai, self::SEMUA, true) ? $nilai : null;
    }

    /** Token lama bernama 'auth_token' dianggap web. */
    public static function dariToken($token): string
    {
        return ($token->name ?? null) === self::ANDROID ? self::ANDROID : self::WEB;
    }

    public static function label(string $platform): string
    {
        return $platform === self::ANDROID ? 'Android' : 'Web';
    }

    public static function kolomLogin(string $platform): string
    {
        return $platform === self::ANDROID ? 'boleh_login_android' : 'boleh_login_web';
    }

    /** Nama token yang termasuk satu platform (web juga mencakup token lama). */
    public static function namaToken(string $platform): array
    {
        return $platform === self::ANDROID ? [self::ANDROID] : [self::WEB, 'auth_token'];
    }

    /** Kunci pengaturan sesi: Android memakai kunci berakhiran _android. */
    public static function kunciSesi(string $dasar, string $platform): string
    {
        return $platform === self::ANDROID ? $dasar . '_android' : $dasar;
    }
}
