import type { ComponentType } from 'react';

// Daftar layar Android yang sudah dibuat. Kunci = url_menu dari Master Menu (mis. '/hrd/karyawan').
// Menu yang tidak ada di sini menampilkan "Belum tersedia di aplikasi".
export type LayarMenu = ComponentType<{ nama: string; url: string }>;

export const layar: Record<string, LayarMenu> = {};
