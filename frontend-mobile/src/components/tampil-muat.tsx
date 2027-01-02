import { router } from 'expo-router';
import type { ReactNode } from 'react';
import { ActivityIndicator, View } from 'react-native';

import { StatusLayar, TANPA_AKSES } from '@/components/status-layar';
import { useTema } from '@/context/tema';
import type { HasilMuat } from '@/hooks/useMuat';

// Menampilkan keadaan memuat / tanpa akses / galat; isi dibuat oleh `children` bila data sudah ada.
export function TampilMuat<T>({
  hasil,
  ulangi,
  children,
}: {
  hasil: HasilMuat<T>;
  ulangi: () => void;
  children: (data: T) => ReactNode;
}) {
  const { warna } = useTema();
  if (hasil.status === 'memuat') {
    return (
      <View className="flex-1 items-center justify-center">
        <ActivityIndicator size="large" color={warna.tautan} />
      </View>
    );
  }
  if (hasil.status === 'tanpa-akses') {
    return <StatusLayar {...TANPA_AKSES} tombol="Kembali" onTombol={() => router.back()} />;
  }
  if (hasil.status === 'galat') {
    return <StatusLayar judul="Gagal memuat" isi={hasil.pesan} tombol="Coba lagi" onTombol={ulangi} />;
  }
  return <>{children(hasil.data)}</>;
}
