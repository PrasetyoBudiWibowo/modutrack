<?php

namespace App\Service\Concerns;

trait NormalizesText
{
    /**
     * @param string[] $biasa   dibersihkan saja: spasi berlebih dirapikan, tag HTML dibuang, kosong jadi null
     * @param string[] $kapital dibersihkan, lalu diubah ke huruf besar
     */
    protected function bersihkanTeks(array $d, array $biasa, array $kapital = []): array
    {
        foreach (array_merge($biasa, $kapital) as $f) {
            if (!array_key_exists($f, $d) || $d[$f] === null) {
                continue;
            }

            $nilai = trim(preg_replace('/\s+/', ' ', strip_tags((string) $d[$f])));
            $d[$f] = $nilai === '' ? null : $nilai;
        }

        foreach ($kapital as $f) {
            if (isset($d[$f])) {
                $d[$f] = mb_strtoupper($d[$f], 'UTF-8');
            }
        }

        return $d;
    }
}
