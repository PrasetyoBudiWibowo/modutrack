"use client";

import { useEffect, useState } from "react";
import {
  getOpsiDepartemenJabatan,
  type OpsiDepartemenJabatan,
  type OpsiDivisiJabatan,
} from "@/service/hrd/jabatanService";

export function useOpsiDepartemen(kdPerusahaan: string) {
  const [hasil, setHasil] = useState<{
    kd: string;
    divisi: OpsiDivisiJabatan[];
    departemen: OpsiDepartemenJabatan[];
  } | null>(null);

  useEffect(() => {
    if (!kdPerusahaan) return;

    let batal = false;

    getOpsiDepartemenJabatan(kdPerusahaan)
      .then((r) => {
        if (!batal) {
          setHasil({
            kd: kdPerusahaan,
            divisi: r.data?.divisi ?? [],
            departemen: r.data?.departemen ?? [],
          });
        }
      })
      .catch(() => {
        if (!batal) setHasil({ kd: kdPerusahaan, divisi: [], departemen: [] });
      });

    return () => {
      batal = true;
    };
  }, [kdPerusahaan]);

  const siap = !!kdPerusahaan && hasil?.kd === kdPerusahaan;

  return {
    divisi: siap ? hasil.divisi : [],
    departemen: siap ? hasil.departemen : [],
    memuat: !!kdPerusahaan && !siap,
  };
}
