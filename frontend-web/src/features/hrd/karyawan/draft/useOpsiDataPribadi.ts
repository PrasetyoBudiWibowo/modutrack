"use client";

import { useEffect, useState } from "react";
import { getOpsiDataPribadi, type OpsiDataPribadi } from "@/service/hrd/karyawanReferensiService";

let cache: OpsiDataPribadi | null = null;
let berjalan: Promise<OpsiDataPribadi> | null = null;

const muat = (): Promise<OpsiDataPribadi> => {
  if (cache) return Promise.resolve(cache);

  berjalan ??= getOpsiDataPribadi()
    .then((r) => {
      cache = r.data;
      return r.data;
    })
    .finally(() => {
      berjalan = null;
    });

  return berjalan;
};

export function useOpsiDataPribadi() {
  const [opsi, setOpsi] = useState<OpsiDataPribadi | null>(cache);
  const [galat, setGalat] = useState(false);

  useEffect(() => {
    if (cache) return;

    let batal = false;

    muat()
      .then((o) => {
        if (!batal) setOpsi(o);
      })
      .catch(() => {
        if (!batal) setGalat(true);
      });

    return () => {
      batal = true;
    };
  }, []);

  return { opsi, memuat: !opsi && !galat, galat };
}
