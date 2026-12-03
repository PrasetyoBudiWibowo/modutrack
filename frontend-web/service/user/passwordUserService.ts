import api from "@/service/api";

export type PasswordSendiriInput = {
  password_lama: string;
  password_baru: string;
  password_baru_confirmation: string;
};

export type PasswordResetHasil = {
  user_name: string;
  password_sementara: string | null;
};

export const updatePasswordSendiri = async (data: PasswordSendiriInput) => {
  const res = await api.post("/ganti-password", data);
  return res.data;
};

export const updatePasswordReset = async (
  kd_user: string,
  password: string,
) => {
  const res = await api.post("/user-management/reset-password", {
    kd_user,
    ...(password ? { password } : {}),
  });
  return res.data;
};
