"use client";

import { useMemo } from "react";
import { usePathname } from "next/navigation";
import { useModuleMenuStore } from "@/src/store/module/moduleMenu/moduleMenuSlice";

export type IzinHalaman = {
  lihat: boolean;
  insert: boolean;
  edit: boolean;
  hapus: boolean;
  export: boolean;
};

const TANPA_IZIN: IzinHalaman = {
  lihat: false,
  insert: false,
  edit: false,
  hapus: false,
  export: false,
};

/**
 * Izin user pada halaman module yang sedang dibuka (/<module>/<halaman>/...).
 * Datanya dari daftar menu module yang sudah dimuat layout, jadi tanpa permintaan baru.
 * Selama daftar belum siap, semua izin false agar tombol tidak sempat tampil lalu hilang.
 * Server tetap memeriksa izin; ini hanya agar tombol yang pasti ditolak tidak ditampilkan.
 */
export function useIzinHalaman(): IzinHalaman & { siap: boolean } {
  const pathname = usePathname();
  const { slug, menus, loading } = useModuleMenuStore();

  return useMemo(() => {
    const [, modul, halaman] = pathname.split("/");

    if (loading || !modul || !halaman || slug !== modul) {
      return { ...TANPA_IZIN, siap: false };
    }

    const url = `/${modul}/${halaman}`;
    const menu = menus.find((m) => m.url_menu === url || m.url_menu === `/dashboard${url}`);

    return { ...(menu?.izin ?? TANPA_IZIN), siap: true };
  }, [pathname, slug, menus, loading]);
}
