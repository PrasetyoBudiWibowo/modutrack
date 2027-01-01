import api from "./api";

// Login. Sukses bila HTTP 200 dan status "success". Galat HTTP (401/403/422/500)
// dilempar axios; layar menerjemahkannya dengan pesanGalat().
export const login = async (username, password) => {
  const res = await api.post("/login", {
    user_name: username,
    password: password,
  });
  if (res.data?.status !== "success" || !res.data?.token) {
    throw new Error("Respons login dari server tidak dikenali.");
  }
  return { token: res.data.token, user: res.data.user };
};

// Memeriksa apakah token masih berlaku; mengembalikan data user.
export const cekSesi = async () => {
  const res = await api.get("/check-session");
  return res.data?.user ?? null;
};

export const logout = async () => {
  try {
    await api.post("/logout");
  } catch {
    // tetap keluar di aplikasi walau server tidak terjangkau
  }
};
