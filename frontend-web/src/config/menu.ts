import type { IconKey } from "./iconMap";

export interface MenuItem {
  name: string;
  url?: string;
  icon?: IconKey;
  children?: MenuItem[];
}

export const staticMenu: MenuItem[] = [
  {
    name: "Dashboard",
    url: "/dashboard",
    icon: "LayoutDashboard",
  },
  {
    name: "Management",
    icon: "Settings",
    children: [
      {
        name: "Module",
        url: "/modules",
      },
      {
        name: "Menu",
        url: "/menus",
      },
      {
        name: "User",
        url: "/users",
      },
      {
        name: "Hak Akses",
        url: "/akses",
      },
      {
        name: "Keamanan",
        url: "/keamanan",
      },
    ],
  },
  {
    name: "Wilayah",
    icon: "MapPinned",
    children: [
      {
        name: "Provinsi",
        url: "/provinsi",
      },
      {
        name: "Kota / Kabupaten",
        url: "/kota",
      },
      {
        name: "Kecamatan",
        url: "/kecamatan",
      },
      {
        name: "Kelurahan / Desa",
        url: "/kelurahan",
      },
    ],
  },
  {
    name: "Import Data",
    icon: "FileSpreadsheet",
    children: [
      {
        name: "Import Excel",
        url: "/import-data",
      },
    ],
  },
];
