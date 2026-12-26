import { useCallback, useEffect, useRef, useState } from "react";
import { getErrorMessage } from "@/src/lib/errorMessage";

type Hasil<T> = { kunci: string; data: T | null; galat: string | null };

export function useMuat<T>(
  ambil: () => Promise<T>,
  kunci: string,
  pesanGalat = "Data gagal dimuat",
) {
  const [ulang, setUlang] = useState(0);
  const [hasil, setHasil] = useState<Hasil<T> | null>(null);
  const ambilRef = useRef(ambil);

  useEffect(() => {
    ambilRef.current = ambil;
  });

  const kunciKini = `${kunci}#${ulang}`;

  useEffect(() => {
    let batal = false;

    ambilRef
      .current()
      .then((data) => {
        if (!batal) setHasil({ kunci: kunciKini, data, galat: null });
      })
      .catch((e) => {
        if (!batal)
          setHasil({ kunci: kunciKini, data: null, galat: getErrorMessage(e, pesanGalat) });
      });

    return () => {
      batal = true;
    };
  }, [kunciKini, pesanGalat]);

  const muatUlang = useCallback(() => setUlang((n) => n + 1), []);

  const sesuai = hasil !== null && hasil.kunci === kunciKini;

  return {
    data: sesuai ? hasil.data : null,
    galat: sesuai ? hasil.galat : null,
    memuat: !sesuai,
    muatUlang,
  };
}
