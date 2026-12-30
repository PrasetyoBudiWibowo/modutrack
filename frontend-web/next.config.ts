import type { NextConfig } from "next";

// Halaman admin yang dulu ada di /dashboard/<halaman>
const HALAMAN_ADMIN = ["akses", "import-data", "keamanan", "menus", "modules", "users"];

const nextConfig: NextConfig = {
  async redirects() {
    return [
      // Tautan lama: /dashboard/users -> /users
      ...HALAMAN_ADMIN.map((h) => ({
        source: `/dashboard/${h}`,
        destination: `/${h}`,
        permanent: false,
      })),
      // Tautan lama: /dashboard/hrd/divisi -> /hrd/divisi (minimal dua segmen,
      // jadi beranda modul /dashboard/hrd tidak terkena)
      {
        source: "/dashboard/:module/:path+",
        destination: "/:module/:path+",
        permanent: false,
      },
    ];
  },
};

export default nextConfig;
