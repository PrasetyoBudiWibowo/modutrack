import { router, useLocalSearchParams } from 'expo-router';
import { ChevronLeft } from 'lucide-react-native';
import { Pressable, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { StatusLayar } from '@/components/status-layar';
import { layar } from '@/layar';

// Pintu masuk semua layar menu. url_menu dipakai sebagai kunci ke daftar layar di src/layar.
export default function LayarMenu() {
  const { url, nama } = useLocalSearchParams<{ url: string; nama?: string }>();
  const Komponen = layar[url];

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
    </SafeAreaView>
  );
}
