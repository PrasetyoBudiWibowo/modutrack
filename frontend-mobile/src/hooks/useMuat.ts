import { useCallback, useEffect, useRef, useState } from 'react';

import { kodeHttp, pesanGalat } from '@/lib/galat';

export type HasilMuat<T> =
  | { status: 'memuat' }
  | { status: 'ok'; data: T }
  | { status: 'tanpa-akses' }
  | { status: 'galat'; pesan: string };

// Memuat data dari service satu kali, plus tarik-untuk-muat-ulang dan tombol coba lagi.
// `ambil` harus stabil (fungsi service langsung, atau dibungkus useCallback).
export function useMuat<T>(ambil: () => Promise<T>) {
  const [hasil, setHasil] = useState<HasilMuat<T>>({ status: 'memuat' });
  const [menyegarkan, setMenyegarkan] = useState(false);
  // Galat saat muat ulang ketika data lama masih ada: data dipertahankan, galat jadi spanduk.
  const [galatSegar, setGalatSegar] = useState<string | null>(null);
  const adaData = useRef(false);

  const muat = useCallback(async () => {
    try {
      const data = await ambil();
      adaData.current = true;
      setGalatSegar(null);
      setHasil({ status: 'ok', data });
    } catch (e) {
      if (kodeHttp(e) === 403) {
        adaData.current = false;
        setHasil({ status: 'tanpa-akses' });
      } else if (adaData.current) {
        setGalatSegar(pesanGalat(e));
      } else {
        setHasil({ status: 'galat', pesan: pesanGalat(e) });
      }
    }
  }, [ambil]);

  useEffect(() => {
    muat();
  }, [muat]);

  const segarkan = useCallback(async () => {
    setMenyegarkan(true);
    await muat();
    setMenyegarkan(false);
  }, [muat]);

  const ulangi = useCallback(() => {
    setHasil({ status: 'memuat' });
    muat();
  }, [muat]);

  return { hasil, menyegarkan, galatSegar, segarkan, ulangi };
}
