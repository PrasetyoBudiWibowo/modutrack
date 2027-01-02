// Pintasan khusus Super Admin di dasbor. Layarnya belum dibuat di aplikasi Android,
// jadi sementara membuka layar "Belum tersedia di aplikasi". Isi daftar ini perlu dikonfirmasi pemilik proyek.
export type MenuSuperAdmin = { nama: string; ikon: string; url: string };

export const MENU_SUPER_ADMIN: MenuSuperAdmin[] = [
  { nama: 'PENGGUNA', ikon: 'UserCog', url: '/super-admin/pengguna' },
  { nama: 'MASTER MENU', ikon: 'Menu', url: '/super-admin/master-menu' },
  { nama: 'MASTER MODULE', ikon: 'Layers', url: '/super-admin/master-module' },
  { nama: 'SESI & KEAMANAN', ikon: 'ShieldCheck', url: '/super-admin/keamanan' },
];
