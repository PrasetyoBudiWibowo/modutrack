import { router, useLocalSearchParams } from 'expo-router';
import { ChevronLeft, ChevronRight } from 'lucide-react-native';
import { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, RefreshControl, ScrollView, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Ikon } from '@/components/ikon';
import { StatusLayar, TANPA_AKSES } from '@/components/status-layar';
import { bangunPohon } from '@/lib/menu';
import type { MenuServer, SimpulMenu } from '@/lib/menu';
import { pesanGalat } from '@/services/galat';
import { ambilMenu } from '@/services/moduleService';

type Hasil = { status: 'memuat' } | { status: 'ok'; pohon: SimpulMenu[] } | { status: 'tanpa-akses' } | { status: 'galat'; pesan: string };

export default function DaftarMenu() {
  const { slug, nama } = useLocalSearchParams<{ slug: string; nama?: string }>();
  const [hasil, setHasil] = useState<Hasil>({ status: 'memuat' });
  const [menyegarkan, setMenyegarkan] = useState(false);

  const muat = useCallback(async () => {
    try {
      const data = await ambilMenu(slug);
      setHasil({ status: 'ok', pohon: bangunPohon((data.menus ?? []) as MenuServer[]) });
    } catch (e) {
      const kode = (e as { response?: { status?: number } })?.response?.status;
      setHasil(kode === 403 ? { status: 'tanpa-akses' } : { status: 'galat', pesan: pesanGalat(e) });
    }
  }, [slug]);

  useEffect(() => {
    muat();
  }, [muat]);

  const segarkan = async () => {
    setMenyegarkan(true);
    await muat();
    setMenyegarkan(false);
  };

  const buka = (s: SimpulMenu) =>
    router.push({ pathname: '/layar', params: { url: s.url_menu ?? '', nama: s.nama_menu } });

  const Baris = ({ s, tingkat }: { s: SimpulMenu; tingkat: number }) => (
    <View>
      {s.url_menu ? (
        <Pressable
          onPress={() => buka(s)}
          style={{ marginLeft: tingkat * 16 }}
          className="flex-row items-center gap-3 rounded-lg border border-outline-200 p-3 active:bg-background-50"
        >
          <Ikon nama={s.icon_menu} size={20} color="#1d4ed8" />
          <Text className="flex-1 text-base text-typography-900">{s.nama_menu}</Text>
          <ChevronRight size={18} color="#8c8c8c" />
        </Pressable>
      ) : (
        <View style={{ marginLeft: tingkat * 16 }} className="flex-row items-center gap-2 pb-1 pt-3">
          <Ikon nama={s.icon_menu} size={18} color="#525252" />
          <Text className="font-bold uppercase text-typography-600">{s.nama_menu}</Text>
        </View>
      )}
      {s.anak.length > 0 ? (
        <View className="gap-2 pt-2">
          {s.anak.map((a) => (
            <Baris key={a.kd_menu} s={a} tingkat={tingkat + 1} />
          ))}
        </View>
      ) : null}
    </View>
  );

  return (
    <SafeAreaView className="flex-1 bg-background-0">
      <View className="flex-row items-center gap-2 px-4 pb-3 pt-3">
        <Pressable onPress={() => router.back()} hitSlop={10} className="p-1">
          <ChevronLeft size={26} color="#1d4ed8" />
        </Pressable>
        <Text className="flex-1 text-xl font-bold text-typography-900" numberOfLines={1}>
          {nama ?? 'Menu'}
        </Text>
      </View>

      {hasil.status === 'memuat' ? (
        <View className="flex-1 items-center justify-center">
          <ActivityIndicator size="large" />
        </View>
      ) : hasil.status === 'tanpa-akses' ? (
        <StatusLayar {...TANPA_AKSES} tombol="Kembali" onTombol={() => router.back()} />
      ) : hasil.status === 'galat' ? (
        <StatusLayar
          judul="Gagal memuat"
          isi={hasil.pesan}
          tombol="Coba lagi"
          onTombol={() => {
            setHasil({ status: 'memuat' });
            muat();
          }}
        />
      ) : hasil.pohon.length === 0 ? (
        <StatusLayar judul="Belum ada menu" isi="Belum ada menu di module ini yang bisa Anda buka di Android." />
      ) : (
        <ScrollView
          contentContainerClassName="gap-2 p-4 pt-0"
          refreshControl={<RefreshControl refreshing={menyegarkan} onRefresh={segarkan} />}
        >
          {hasil.pohon.map((s) => (
            <Baris key={s.kd_menu} s={s} tingkat={0} />
          ))}
        </ScrollView>
      )}
    </SafeAreaView>
  );
}
