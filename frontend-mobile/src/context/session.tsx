import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';

import { daftarkanPenangan } from '@/services/api';
import { cekSesi, login as apiLogin, logout as apiLogout } from '@/services/authService';
import { hapusToken, muatToken, simpanToken } from '@/services/tokenStore';

export type UserSesi = {
  user_name: string;
  level_user_id?: number | string;
  level_user?: { level_user: string }[];
  wajib_ganti_password?: boolean;
  [kunci: string]: unknown;
};

type Status = 'memuat' | 'keluar' | 'masuk';

type NilaiSesi = {
  status: Status;
  user: UserSesi | null;
  wajibGantiPassword: boolean;
  // Pesan yang ditampilkan di layar login (mis. sesi berakhir); hilang setelah dibaca.
  pemberitahuan: string | null;
  hapusPemberitahuan: () => void;
  masuk: (username: string, password: string) => Promise<void>;
  keluar: () => Promise<void>;
};

const Konteks = createContext<NilaiSesi | null>(null);

export function SessionProvider({ children }: { children: ReactNode }) {
  const [status, setStatus] = useState<Status>('memuat');
  const [user, setUser] = useState<UserSesi | null>(null);
  const [wajibGanti, setWajibGanti] = useState(false);
  const [pemberitahuan, setPemberitahuan] = useState<string | null>(null);

  const bersihkanSesi = useCallback(async (pesan: string | null) => {
    await hapusToken();
    setUser(null);
    setWajibGanti(false);
    setPemberitahuan(pesan);
    setStatus('keluar');
  }, []);

  // Penanganan global dari interceptor axios.
  useEffect(() => {
    daftarkanPenangan({
      sesiBerakhir: (pesan?: string) => {
        bersihkanSesi(pesan || 'Sesi Anda telah berakhir. Silakan masuk kembali.');
      },
      wajibGantiPassword: () => setWajibGanti(true),
    });
  }, [bersihkanSesi]);

  // Saat aplikasi dibuka: pakai token tersimpan bila masih berlaku.
  useEffect(() => {
    let batal = false;
    (async () => {
      const token = await muatToken();
      if (!token) {
        if (!batal) setStatus('keluar');
        return;
      }
      try {
        const data = await cekSesi();
        if (batal) return;
        setUser(data);
        setWajibGanti(Boolean(data?.wajib_ganti_password));
        setStatus('masuk');
      } catch (e) {
        if (batal) return;
        const kode = (e as { response?: { status?: number } })?.response?.status;
        if (kode === 401) {
          // penangan 401 sudah membersihkan sesi dan mengisi pesan
          return;
        }
        // Server tidak terjangkau: token dipertahankan, pengguna diminta masuk lagi.
        setPemberitahuan('Tidak dapat terhubung ke server. Periksa sambungan lalu masuk kembali.');
        setStatus('keluar');
      }
    })();
    return () => {
      batal = true;
    };
  }, []);

  const masuk = useCallback(async (username: string, password: string) => {
    const { token, user: u } = await apiLogin(username, password);
    await simpanToken(token);
    setUser(u);
    setWajibGanti(Boolean(u?.wajib_ganti_password));
    setPemberitahuan(null);
    setStatus('masuk');
  }, []);

  const keluar = useCallback(async () => {
    await apiLogout();
    await bersihkanSesi(null);
  }, [bersihkanSesi]);

  const nilai = useMemo<NilaiSesi>(
    () => ({
      status,
      user,
      wajibGantiPassword: wajibGanti,
      pemberitahuan,
      hapusPemberitahuan: () => setPemberitahuan(null),
      masuk,
      keluar,
    }),
    [status, user, wajibGanti, pemberitahuan, masuk, keluar]
  );

  return <Konteks.Provider value={nilai}>{children}</Konteks.Provider>;
}

export function useSession(): NilaiSesi {
  const v = useContext(Konteks);
  if (!v) throw new Error('useSession harus dipakai di dalam SessionProvider');
  return v;
}
