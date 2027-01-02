import type { ComponentType } from 'react';

// Daftar layar Android yang sudah dibuat. Kunci = url_menu dari Master Menu (mis. '/hrd/divisi').
// Menu yang tidak ada di sini menampilkan "Belum tersedia di aplikasi".
// Contoh nanti:  '/hrd/divisi': DivisiPage,   (impor dari '@/features/hrd/divisi/DivisiPage')
export type LayarMenu = ComponentType<{ nama: string; url: string }>;

export const petaLayar: Record<string, LayarMenu> = {};
