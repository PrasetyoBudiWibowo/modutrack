import api from "./api";

// Daftar module milik user yang sedang login.
export const ambilModule = async () => {
  const res = await api.get("/me/modules");
  return res.data?.data ?? { is_super_admin: false, modules: [] };
};

// Menu sebuah module. slug = url_module tanpa awalan "/dashboard/".
export const ambilMenu = async (slug) => {
  const res = await api.get(`/module-menu/${slug}`);
  return res.data?.data ?? { module: null, menus: [] };
};
