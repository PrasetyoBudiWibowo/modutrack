export type IzinMenu = {
  lihat?: boolean;
  insert?: boolean;
  edit?: boolean;
  hapus?: boolean;
  export?: boolean;
};

export type MenuServer = {
  kd_menu: string;
  parent_menu: string | null;
  nama_menu: string;
  icon_menu?: string | null;
  url_menu: string | null;
  urutan?: number | null;
  platform?: string;
  izin?: IzinMenu;
};

export type SimpulMenu = MenuServer & { anak: SimpulMenu[] };

// "/dashboard/hrd" -> "hrd"
export function slugModule(urlModule: string): string {
  return urlModule.replace(/^\/?dashboard\//, '').replace(/^\/+/, '');
}

function urut(a: SimpulMenu, b: SimpulMenu) {
  const u = (a.urutan ?? 9999) - (b.urutan ?? 9999);
  return u !== 0 ? u : a.nama_menu.localeCompare(b.nama_menu);
}

// Menu dari server berupa daftar datar; di sini dibuat pohon. Grup tanpa isi dibuang.
export function bangunPohon(menus: MenuServer[]): SimpulMenu[] {
  const peta = new Map<string, SimpulMenu>();
  menus.forEach((m) => peta.set(m.kd_menu, { ...m, anak: [] }));
  const akar: SimpulMenu[] = [];
  peta.forEach((s) => {
    const induk = s.parent_menu ? peta.get(s.parent_menu) : undefined;
    (induk ? induk.anak : akar).push(s);
  });
  const rapikan = (daftar: SimpulMenu[]): SimpulMenu[] =>
    daftar
      .map((s) => ({ ...s, anak: rapikan(s.anak) }))
      .filter((s) => s.url_menu || s.anak.length > 0)
      .sort(urut);
  return rapikan(akar);
}
