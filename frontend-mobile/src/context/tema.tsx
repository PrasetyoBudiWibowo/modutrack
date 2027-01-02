import * as SecureStore from 'expo-secure-store';
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import { useColorScheme } from 'react-native';

export type ModeTema = 'terang' | 'gelap';

const KUNCI = 'modutrack_tema';

// Warna untuk bagian yang tidak bisa memakai kelas Tailwind (ikon, placeholder, gradasi).
export type WarnaTema = {
  ikon: string; // ikon netral
  teksSamar: string; // placeholder
  tautan: string; // ikon/teks biru yang terbaca di latar
  glowA: string;
  glowB: string;
  glowAOpasitas: number;
  glowBOpasitas: number;
};

const WARNA: Record<ModeTema, WarnaTema> = {
  terang: {
    ikon: '#64748b',
    teksSamar: '#64748b',
    tautan: '#1d4ed8',
    glowA: '#3b82f6',
    glowB: '#22d3ee',
    glowAOpasitas: 0.5,
    glowBOpasitas: 0.4,
  },
  gelap: {
    ikon: '#a3adbf',
    teksSamar: '#8b97ad',
    tautan: '#7fb0ff',
    glowA: '#2563eb',
    glowB: '#14b8a6',
    glowAOpasitas: 0.45,
    glowBOpasitas: 0.35,
  },
};

type NilaiTema = {
  mode: ModeTema;
  gelap: boolean;
  warna: WarnaTema;
  ganti: () => void;
};

const Konteks = createContext<NilaiTema | null>(null);

// Mode terang/gelap. Pilihan pengguna disimpan; bila belum memilih, mengikuti pengaturan HP.
export function TemaProvider({ children }: { children: ReactNode }) {
  const sistem = useColorScheme();
  const [pilihan, setPilihan] = useState<ModeTema | null>(null);
  const [siap, setSiap] = useState(false);

  useEffect(() => {
    let batal = false;
    (async () => {
      try {
        const v = await SecureStore.getItemAsync(KUNCI);
        if (!batal && (v === 'terang' || v === 'gelap')) setPilihan(v);
      } catch {
        // tanpa pilihan tersimpan: ikut pengaturan HP
      }
      if (!batal) setSiap(true);
    })();
    return () => {
      batal = true;
    };
  }, []);

  const mode: ModeTema = pilihan ?? (sistem === 'dark' ? 'gelap' : 'terang');

  const ganti = useCallback(() => {
    const berikut: ModeTema = mode === 'gelap' ? 'terang' : 'gelap';
    setPilihan(berikut);
    SecureStore.setItemAsync(KUNCI, berikut).catch(() => {});
  }, [mode]);

  const nilai = useMemo<NilaiTema>(
    () => ({ mode, gelap: mode === 'gelap', warna: WARNA[mode], ganti }),
    [mode, ganti]
  );

  // Menunggu pilihan tersimpan terbaca (splash masih tampil) supaya tidak berkedip.
  if (!siap) return null;
  return <Konteks.Provider value={nilai}>{children}</Konteks.Provider>;
}

export function useTema(): NilaiTema {
  const v = useContext(Konteks);
  if (!v) throw new Error('useTema harus dipakai di dalam TemaProvider');
  return v;
}
