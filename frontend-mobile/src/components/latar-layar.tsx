import type { ReactNode } from 'react';
import { View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { GlowLatar } from '@/components/glow-latar';

// Latar bersama semua layar di dalam aplikasi: warna dasar, sorotan cahaya di atas, dan area aman.
export function LatarLayar({ children }: { children: ReactNode }) {
  return (
    <View className="flex-1 bg-[#f1f3f7] dark:bg-[#05070d]">
      <GlowLatar tinggi={300} />
      <SafeAreaView className="flex-1">{children}</SafeAreaView>
    </View>
  );
}
