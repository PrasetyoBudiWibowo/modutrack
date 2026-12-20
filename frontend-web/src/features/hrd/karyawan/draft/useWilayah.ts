"use client";

import { useEffect, useState } from "react";
import {
  getOpsiWilayah,
  type LevelWilayah,
  type OpsiWilayah,
} from "@/service/hrd/karyawanReferensiService";

// Daftar wilayah jarang berubah, jadi disimpan selama halaman terbuka agar tidak diminta berulang.
const cache = new Map<string, OpsiWilayah[]>();
const berjalan = new Map<string, Promise<OpsiWilayah[]>>();

const muat = (level: LevelWilayah, induk: string): Promise<OpsiWilayah[]> => {
  const kunci = `${level}:${induk}`;
  const ada = cache.get(kunci);

  if (ada) return Promise.resolve(ada);

  let p = berjalan.get(kunci);

  if (!p) {
    p = getOpsiWilayah(level, induk || undefined)
      .then((r) => {
        cache.set(kunci, r.data);
        return r.data;
      })
      .finally(() => berjalan.delete(kunci));

    berjalan.set(kunci, p);
  }

  return p;
};

/**
 * Pilihan wilayah untuk satu tingkat. `induk` = kode wilayah di atasnya;
 * selama induknya kosong (untuk selain provinsi), daftarnya kosong dan tidak ada permintaan.
 */
export function useWilayah(level: LevelWilayah, induk: string) {
  const perlu = level === "provinsi" || induk !== "";
  const kunci = `${level}:${induk}`;

  const [hasil, setHasil] = useState<{ kunci: string; data: OpsiWilayah[]; galat: boolean } | null>(
    null,
  );

  useEffect(() => {
    if (!perlu) return;

    let batal = false;

    muat(level, induk)
      .then((data) => {
        if (!batal) setHasil({ kunci, data, galat: false });
      })
      .catch(() => {
        if (!batal) setHasil({ kunci, data: [], galat: true });
      });

    return () => {
      batal = true;
    };
  }, [level, induk, kunci, perlu]);

  const siap = perlu && hasil?.kunci === kunci;

  return {
    data: siap ? hasil.data : [],
    memuat: perlu && !siap,
    galat: siap ? hasil.galat : false,
  };
}
