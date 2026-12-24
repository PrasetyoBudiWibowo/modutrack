"use client";

import { useEffect, useState } from "react";
import { getOpsiWilayah, type OpsiWilayah } from "@/service/hrd/karyawanReferensiService";

let cache: OpsiWilayah[] | null = null;
let berjalan: Promise<OpsiWilayah[]> | null = null;

const muat = (): Promise<OpsiWilayah[]> => {
  if (cache) return Promise.resolve(cache);

  berjalan ??= getOpsiWilayah("kota")
    .then((r) => {
      cache = r.data;
      return r.data;
    })
    .finally(() => {
      berjalan = null;
    });

  return berjalan;
};

export function useSemuaKota() {
  const [hasil, setHasil] = useState<{ data: OpsiWilayah[]; galat: boolean } | null>(
    cache ? { data: cache, galat: false } : null,
  );

  useEffect(() => {
    if (cache) return;

    let batal = false;

    muat()
      .then((data) => {
        if (!batal) setHasil({ data, galat: false });
      })
      .catch(() => {
        if (!batal) setHasil({ data: [], galat: true });
      });

    return () => {
      batal = true;
    };
  }, []);

  return { data: hasil?.data ?? [], memuat: !hasil, galat: hasil?.galat ?? false };
}
