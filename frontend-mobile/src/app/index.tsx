import { router } from 'expo-router';
import { ChevronRight } from 'lucide-react-native';
import { useCallback, useEffect, useState } from 'react';
import { ActivityIndicator, Pressable, RefreshControl, ScrollView, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Ikon } from '@/components/ikon';
import { StatusLayar } from '@/components/status-layar';
import { useSession } from '@/context/session';
import { slugModule } from '@/lib/menu';
import { pesanGalat } from '@/services/galat';
import { ambilModule } from '@/services/moduleService';

type Modul = { kd_module: string; nama_module: string; icon_module?: string | null; url_module: string };

// Bentuk level_user berbeda antara login (daftar objek) dan cek sesi (bisa teks), jadi dibaca dengan aman.
function namaLevel(nilai: unknown): string {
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

export default function Beranda() {
  const { user, keluar } = useSession();
  const [modul, setModul] = useState<Modul[] | null>(null);
  const [galat, setGalat] = useState<string | null>(null);
  const [menyegarkan, setMenyegarkan] = useState(false);

  const muat = useCallback(async () => {
    try {
      const data = await ambilModule();
      setModul(data.modules ?? []);
      setGalat(null);
    } catch (e) {
      setGalat(pesanGalat(e));
    }
  }, []);

  useEffect(() => {
    muat();
  }, [muat]);

  const segarkan = async () => {
    setMenyegarkan(true);
    await muat();
    setMenyegarkan(false);
  };

  return (
    <SafeAreaView className="flex-1 bg-background-0">
      <View className="flex-row items-center justify-between px-6 pb-3 pt-4">
        <View className="flex-1 pr-3">
          <Text className="text-typography-600">Halo,</Text>
          <Text className="text-xl font-bold text-typography-900" numberOfLines={1}>
            {user?.user_name}
          </Text>
          <Text className="text-sm text-typography-500" numberOfLines={1}>
            {namaLevel(user?.level_user)}
          </Text>
        </View>
        <Pressable onPress={keluar} hitSlop={8}>
          <Text className="font-semibold text-primary-600">Keluar</Text>
        </Pressable>
      </View>

      {modul === null && !galat ? (
        <View className="flex-1 items-center justify-center">
          <ActivityIndicator size="large" />
        </View>
      ) : galat && modul === null ? (
        <StatusLayar
          judul="Gagal memuat"
          isi={galat}
          tombol="Coba lagi"
          onTombol={() => {
            setGalat(null);
            muat();
          }}
        />
      ) : (
        <ScrollView
          contentContainerClassName="gap-3 p-6 pt-2 flex-grow"
          refreshControl={<RefreshControl refreshing={menyegarkan} onRefresh={segarkan} />}
        >
          {galat ? (
            <View className="rounded-lg border border-error-300 bg-error-50 p-3">
              <Text className="text-error-700">{galat}</Text>
            </View>
          ) : null}

          {modul && modul.length === 0 ? (
            <StatusLayar
              judul="Belum ada module"
              isi="Akun Anda belum diberi akses ke module apa pun. Hubungi administrator."
            />
          ) : (
            modul?.map((m) => (
              <Pressable
                key={m.kd_module}
                onPress={() =>
                  router.push({
                    pathname: '/modul/[slug]',
                    params: { slug: slugModule(m.url_module), nama: m.nama_module },
                  })
                }
                className="flex-row items-center gap-4 rounded-xl border border-outline-200 bg-background-0 p-4 active:bg-background-50"
              >
                <View className="h-12 w-12 items-center justify-center rounded-lg bg-primary-50">
                  <Ikon nama={m.icon_module} size={26} color="#1d4ed8" />
                </View>
                <Text className="flex-1 text-lg font-semibold text-typography-900">{m.nama_module}</Text>
                <ChevronRight size={22} color="#8c8c8c" />
              </Pressable>
            ))
          )}
        </ScrollView>
      )}
    </SafeAreaView>
  );
}
