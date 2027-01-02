import { router } from 'expo-router';
import { ChevronRight } from 'lucide-react-native';
import { Pressable, Text, View } from 'react-native';

import { Ikon } from '@/components/ikon';
import { useTema } from '@/context/tema';
import { slugModule } from '@/lib/menu';
import type { Modul } from '@/services/module/moduleService';

export function KartuModul({ modul }: { modul: Modul }) {
  const { warna } = useTema();
  return (
    <Pressable
      onPress={() =>
        router.push({
          pathname: '/modul/[slug]',
          params: { slug: slugModule(modul.url_module), nama: modul.nama_module },
        })
      }
      accessibilityRole="button"
      className="flex-row items-center gap-4 rounded-2xl border border-[#e2e6ee] bg-white p-4 active:opacity-80 dark:border-[#262c3a] dark:bg-[#10141d]"
    >
      <View className="h-12 w-12 items-center justify-center rounded-[14px] bg-[#2563eb] shadow-md shadow-blue-600/40">
        <Ikon nama={modul.icon_module} size={24} color="#ffffff" />
      </View>
      <Text className="flex-1 text-lg font-semibold text-[#0b1220] dark:text-[#f8fafc]">
        {modul.nama_module}
      </Text>
      <ChevronRight size={22} color={warna.ikon} />
    </Pressable>
  );
}
