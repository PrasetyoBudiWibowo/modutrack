import { Pressable, Text, View } from 'react-native';

import { LatarLayar } from '@/components/latar-layar';
import { TombolTema } from '@/components/tombol-tema';
import { useSession } from '@/context/session';

// Tempat layar ganti password wajib (tahap 4.6). Sementara hanya memberi tahu dan menyediakan Keluar.
export default function GantiPasswordPage() {
  const { keluar } = useSession();
  return (
    <LatarLayar>
      <View className="items-end px-6 pt-6">
        <TombolTema />
      </View>
      <View className="flex-1 justify-center gap-4 p-6">
        <Text className="text-2xl font-bold text-[#0b1220] dark:text-[#f8fafc]">Password harus diganti</Text>
        <Text className="text-[#4b5565] dark:text-[#a3adbf]">
          Akun Anda wajib mengganti password sebelum dipakai. Layar ganti password di aplikasi
          sedang disiapkan; untuk sementara silakan ganti password lewat versi web.
        </Text>
        <Pressable
          onPress={keluar}
          accessibilityRole="button"
          className="h-12 items-center justify-center rounded-2xl border border-[#e2e6ee] bg-white dark:border-[#262c3a] dark:bg-[#10141d]"
        >
          <Text className="text-base font-semibold text-[#1d4ed8] dark:text-[#7fb0ff]">Keluar</Text>
        </Pressable>
      </View>
    </LatarLayar>
  );
}
