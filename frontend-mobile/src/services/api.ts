import axios from 'axios';

import { API_URL, PLATFORM } from '@/config';

import { ambilTokenMemori } from './auth/tokenStore';

// Penghubung aplikasi Android ke backend Laravel. Alamat diatur di src/config.ts.
const api = axios.create({
  baseURL: API_URL,
  timeout: 20000,
  headers: { 'X-Platform': PLATFORM, Accept: 'application/json' },
});

// Pemroses kejadian global; didaftarkan oleh SessionProvider.
type Penangan = {
  sesiBerakhir?: (pesan?: string) => void;
  wajibGantiPassword?: () => void;
};
const penangan: Penangan = {};

export function daftarkanPenangan(p: Penangan) {
  penangan.sesiBerakhir = p.sesiBerakhir;
  penangan.wajibGantiPassword = p.wajibGantiPassword;
}

api.interceptors.request.use((config) => {
  const token = ambilTokenMemori();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (res) => res,
  (error) => {
    const res = error.response;
    const url: string = error.config?.url ?? '';
    if (res) {
      // Keputusan selalu dari kode HTTP, karena isi "status" di body tidak seragam.
      if (res.status === 401 && url !== '/login') {
        penangan.sesiBerakhir?.(res.data?.message);
      } else if (res.status === 403 && res.data?.code === 'WAJIB_GANTI_PASSWORD') {
        penangan.wajibGantiPassword?.();
      }
    }
    return Promise.reject(error);
  }
);

export default api;
