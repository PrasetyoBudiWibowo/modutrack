import api from "@/service/api";

export type UserBaruInput = {
  user_name: string;
  level_user_id: string;
  email: string;
  password: string; // kosong = password acak dibuat sistem
};

export type UserBaruInputErrors = { [K in keyof UserBaruInput]?: string };

export type UserBaruHasil = {
  user_name: string;
  password_sementara: string | null;
  wajib_ganti_password: boolean;
};

export const createUserBaru = async (data: UserBaruInput) => {
  const res = await api.post("/user-management/buat", {
    user_name: data.user_name,
    level_user_id: Number(data.level_user_id),
    ...(data.email ? { email: data.email } : {}),
    ...(data.password ? { password: data.password } : {}),
  });
  return res.data;
};
