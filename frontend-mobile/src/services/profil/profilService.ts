import { API_URL, PLATFORM } from "@/config";

import api from "../api";
import { ambilTokenMemori } from "../auth/tokenStore";

export type Profil = {
  user_name: string;
  level: string | null;
  punya_karyawan: boolean;
  nama_tampil: string | null;
  perusahaan: string | null;
  divisi: string | null;
  departemen: string | null;
  jabatan: string | null;
  ada_foto: boolean;
};

export async function ambilProfil(): Promise<Profil | null> {
  try {
    const res = await api.get("/me/profil");
    return (res.data?.data as Profil) ?? null;
  } catch {
    return null;
  }
}

export async function ambilFotoDataUri(): Promise<string | null> {
  try {
    const res = await fetch(`${API_URL}/me/foto`, {
      headers: {
        Authorization: `Bearer ${ambilTokenMemori() ?? ""}`,
        "X-Platform": PLATFORM,
        Accept: "application/json",
      },
    });

    if (!res.ok) {
      console.warn("[foto] server menjawab HTTP", res.status);
      return null;
    }

    const blob = await res.blob();

    return await new Promise<string | null>((selesai) => {
      const pembaca = new FileReader();
      pembaca.onloadend = () =>
        selesai(typeof pembaca.result === "string" ? pembaca.result : null);
      pembaca.onerror = () => selesai(null);
      pembaca.readAsDataURL(blob);
    });
  } catch (e) {
    console.warn("[foto] gagal mengambil foto:", e);
    return null;
  }
}
