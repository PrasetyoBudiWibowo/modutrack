import api from "@/service/api";
import type { Module } from "@/service/module/moduleService";

export type PlatformMenu = "WEB" | "ANDROID" | "KEDUANYA";

export type Menu = {
  kd_menu: string;
  kd_module: string;
  parent_menu: string | null;
  nama_menu: string;
  icon_menu: string | null;
  url_menu: string | null;
  urutan: number;
  platform: PlatformMenu;
  status_akses: "AKTIF" | "TIDAK";
  module?: Module;
  parent?: Menu;
};

export type MenuInput = {
  kd_module: string;
  parent_menu: string;
  nama_menu: string;
  icon_menu: string;
  url_menu: string;
  urutan: number;
  is_parent: boolean;
  platform: PlatformMenu;
};

export type MenuInputErrors = {
  [K in keyof MenuInput]?: string;
};

export const getAllMenu = async () => {
  const res = await api.get("/menu");
  return res.data;
};

export const createMenu = async (data: MenuInput) => {
  const res = await api.post("/menu/create", data);
  return res.data;
};

export const updateMenu = async (kd_menu: string, data: MenuInput) => {
  const res = await api.put(`/menu/${kd_menu}`, data);
  return res.data;
};

export const toggleStatusMenu = async (kd_menu: string) => {
  const res = await api.patch(`/menu/${kd_menu}/toggle-status`);
  return res.data;
};
