import { router } from 'expo-router';
import { ChevronLeft } from 'lucide-react-native';
import { Pressable, Text, View } from 'react-native';

import { TombolTema } from '@/components/tombol-tema';
import { useTema } from '@/context/tema';

// Judul layar dengan tombol kembali dan tombol mode terang/gelap.
export function HeaderLayar({ judul }: { judul: string }) {
  const { warna } = useTema();
  return (
    <View className="flex-row items-center gap-1 px-3 pb-2 pt-4">
      <Pressable
        onPress={() => router.back()}
        hitSlop={10}
        accessibilityRole="button"
        accessibilityLabel="Kembali"
        className="h-11 w-11 items-center justify-center"
      >
        <ChevronLeft size={26} color={warna.tautan} />
      </Pressable>
      <Text
        className="flex-1 text-2xl font-bold text-[#0b1220] dark:text-[#f8fafc]"
        numberOfLines={1}
      >
        {judul}
      </Text>
      <TombolTema />
    </View>
  );
}
