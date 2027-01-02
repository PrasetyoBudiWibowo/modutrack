// Bentuk level_user berbeda antara login (daftar objek) dan cek sesi (bisa teks), jadi dibaca dengan aman.
export function namaLevel(nilai: unknown): string {
  if (!nilai) return '';
  if (typeof nilai === 'string') return nilai;
  if (Array.isArray(nilai)) {
    return nilai
      .map((l) => (typeof l === 'string' ? l : ((l as { level_user?: string })?.level_user ?? '')))
      .filter(Boolean)
      .join(', ');
  }
  return (nilai as { level_user?: string })?.level_user ?? '';
}
