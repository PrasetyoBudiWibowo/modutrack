"use client";

import { useEffect, useState } from "react";
import {
  getOpsiKontrakPenempatan,
  getOpsiStruktur,
  type OpsiKontrakPenempatan,
  type OpsiStruktur,
} from "@/service/hrd/karyawanReferensiService";

// ---- pilihan umum: perusahaan, jenis kontrak, jenis penempatan ----
let cacheUmum: OpsiKontrakPenempatan | null = null;
let berjalanUmum: Promise<OpsiKontrakPenempatan> | null = null;

const muatUmum = (): Promise<OpsiKontrakPenempatan> => {
  if (cacheUmum) return Promise.resolve(cacheUmum);

  berjalanUmum ??= getOpsiKontrakPenempatan()
    .then((r) => {
      cacheUmum = r.data;
      return r.data;
    })
    .finally(() => {
      berjalanUmum = null;
    });

  return berjalanUmum;
};

export function useOpsiKontrakPenempatan() {
  const [opsi, setOpsi] = useState<OpsiKontrakPenempatan | null>(cacheUmum);
  const [galat, setGalat] = useState(false);

  useEffect(() => {
    if (cacheUmum) return;

    let batal = false;

    muatUmum()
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

// ---- struktur organisasi per perusahaan: divisi, departemen, jabatan ----
const cacheStruktur = new Map<string, OpsiStruktur>();
const berjalanStruktur = new Map<string, Promise<OpsiStruktur>>();

const muatStruktur = (kd: string): Promise<OpsiStruktur> => {
  const ada = cacheStruktur.get(kd);

  if (ada) return Promise.resolve(ada);

  let p = berjalanStruktur.get(kd);

  if (!p) {
    p = getOpsiStruktur(kd)
      .then((r) => {
        cacheStruktur.set(kd, r.data);
        return r.data;
      })
      .finally(() => berjalanStruktur.delete(kd));

    berjalanStruktur.set(kd, p);
  }

  return p;
};

/** Divisi, departemen, dan jabatan milik satu perusahaan. Kosong selama perusahaan belum dipilih. */
export function useOpsiStruktur(kdPerusahaan: string) {
  const [hasil, setHasil] = useState<{ kd: string; data: OpsiStruktur | null } | null>(null);

  useEffect(() => {
    if (!kdPerusahaan) return;

    let batal = false;

    muatStruktur(kdPerusahaan)
      .then((data) => {
        if (!batal) setHasil({ kd: kdPerusahaan, data });
      })
      .catch(() => {
        if (!batal) setHasil({ kd: kdPerusahaan, data: null });
      });

    return () => {
      batal = true;
    };
  }, [kdPerusahaan]);

  const siap = kdPerusahaan !== "" && hasil?.kd === kdPerusahaan;

  return {
    struktur: siap ? hasil.data : null,
    memuat: kdPerusahaan !== "" && !siap,
    galat: siap && hasil.data === null,
  };
}
