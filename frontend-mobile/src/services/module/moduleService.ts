import type { MenuServer } from '@/lib/menu';

import api from '../api';

export type Modul = {
  kd_module: string;
  nama_module: string;
  icon_module?: string | null;
  url_module: string;
};

export type DataModule = { is_super_admin: boolean; modules: Modul[] };
export type DataMenu = { module: Modul | null; menus: MenuServer[] };

// Daftar module milik user yang sedang login.
export async function ambilModule(): Promise<DataModule> {
  const res = await api.get('/me/modules');
  return res.data?.data ?? { is_super_admin: false, modules: [] };
}

// Menu sebuah module. slug = url_module tanpa awalan "/dashboard/".
export async function ambilMenu(slug: string): Promise<DataMenu> {
  const res = await api.get(`/module-menu/${slug}`);
  return res.data?.data ?? { module: null, menus: [] };
}
