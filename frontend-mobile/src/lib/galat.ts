// Mengubah galat axios menjadi kalimat yang dimengerti pengguna.
type GalatAxios = {
  code?: string;
  message?: string;
  response?: {
    status: number;
    data?: { message?: string; errors?: Record<string, string[] | string> };
  };
};

export function kodeHttp(error: unknown): number | undefined {
  return (error as GalatAxios)?.response?.status;
}

export function pesanGalat(error: unknown): string {
  const e = (error ?? {}) as GalatAxios;
  const res = e.response;

  if (!res) {
    if (e.code === 'ECONNABORTED') {
      return 'Server tidak merespons. Periksa sambungan internet Anda lalu coba lagi.';
    }
    return 'Tidak dapat terhubung ke server. Periksa sambungan internet Anda lalu coba lagi.';
  }

  const errors = res.data?.errors;
  if (errors && typeof errors === 'object') {
    const daftar = Object.values(errors).flatMap((v) => (Array.isArray(v) ? v : [v]));
    if (daftar.length > 0) return daftar.join('\n');
  }

  if (res.data?.message) return res.data.message;

  if (res.status >= 500) return 'Terjadi gangguan di server. Coba lagi beberapa saat lagi.';
  if (res.status === 404) return 'Data yang diminta tidak ditemukan.';
  return 'Permintaan tidak dapat diproses. Coba lagi.';
}
