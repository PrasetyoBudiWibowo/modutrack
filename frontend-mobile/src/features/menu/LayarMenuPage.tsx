import { router, useLocalSearchParams } from 'expo-router';

import { HeaderLayar } from '@/components/header-layar';
import { LatarLayar } from '@/components/latar-layar';
import { StatusLayar } from '@/components/status-layar';

import { petaLayar } from './petaLayar';

// Pintu masuk semua layar menu. url_menu dipakai sebagai kunci ke petaLayar.
export default function LayarMenuPage() {
  const { url, nama } = useLocalSearchParams<{ url: string; nama?: string }>();
  const Komponen = petaLayar[url];

  return (
    <LatarLayar>
      <HeaderLayar judul={nama ?? 'Menu'} />
      {Komponen ? (
        <Komponen nama={nama ?? ''} url={url} />
      ) : (
        <StatusLayar
          judul="Belum tersedia di aplikasi"
          isi="Menu ini sudah bisa Anda akses, tetapi tampilannya belum dibuat di aplikasi Android. Untuk sementara gunakan versi web."
          tombol="Kembali"
          onTombol={() => router.back()}
        />
      )}
    </LatarLayar>
  );
}
