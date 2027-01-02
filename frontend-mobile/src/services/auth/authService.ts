import api from '../api';

export type UserSesi = {
  user_name: string;
  level_user_id?: number | string;
  level_user?: unknown;
  wajib_ganti_password?: boolean;
  [kunci: string]: unknown;
};

// Login. Sukses bila HTTP 200 dan status "success". Galat HTTP (401/403/422/500)
// dilempar axios; layar menerjemahkannya dengan pesanGalat().
export async function login(username: string, password: string) {
  const res = await api.post('/login', { user_name: username, password });
  if (res.data?.status !== 'success' || !res.data?.token) {
    throw new Error('Respons login dari server tidak dikenali.');
  }
  return { token: res.data.token as string, user: res.data.user as UserSesi };
}

// Memeriksa apakah token masih berlaku; mengembalikan data user.
export async function cekSesi(): Promise<UserSesi | null> {
  const res = await api.get('/check-session');
  return (res.data?.user as UserSesi) ?? null;
}

export async function logout(): Promise<void> {
  try {
    await api.post('/logout');
  } catch {
    // tetap keluar di aplikasi walau server tidak terjangkau
  }
}
