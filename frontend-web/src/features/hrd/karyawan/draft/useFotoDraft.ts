import { useCallback, useEffect, useState } from "react";
import { getFotoDraft, type FotoInfo } from "@/service/hrd/karyawanBerkasService";
import { getErrorMessage } from "@/src/lib/errorMessage";

export function useFotoDraft(kd: string) {
  const [foto, setFoto] = useState<FotoInfo | null>(null);
  const [memuat, setMemuat] = useState(true);
  const [galat, setGalat] = useState<string | null>(null);

  useEffect(() => {
    let batal = false;

    getFotoDraft(kd)
      .then((r) => {
        if (!batal) setFoto(r.data);
      })
      .catch((e) => {
        if (!batal) setGalat(getErrorMessage(e, "Foto gagal dimuat"));
      })
      .finally(() => {
        if (!batal) setMemuat(false);
      });

    return () => {
      batal = true;
    };
  }, [kd]);

  const segarkan = useCallback(async () => {
    try {
      const r = await getFotoDraft(kd);
      setFoto(r.data);
      setGalat(null);
    } catch (e) {
      setGalat(getErrorMessage(e, "Foto gagal dimuat"));
    }
  }, [kd]);

  return { foto, setFoto, memuat, galat, segarkan };
}

export type FotoDraftState = ReturnType<typeof useFotoDraft>;
