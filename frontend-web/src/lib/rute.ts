// Satu-satunya tempat yang menentukan bentuk URL halaman modul.
//
// Aturan:
//  - Beranda modul        : /dashboard/<module>            (contoh: /dashboard/hrd)
//  - Halaman dalam modul  : /<module>/<halaman>            (contoh: /hrd/divisi)
//  - Halaman admin        : /<halaman>                     (contoh: /users)
// Jangan menulis "/dashboard/${module}/..." langsung di komponen. Pakai helper ini.

export const urlBerandaModule = (module: string): string => `/dashboard/${module}`;

export const urlHalaman = (module: string, ...segmen: string[]): string =>
  `/${[module, ...segmen].join("/")}`;
