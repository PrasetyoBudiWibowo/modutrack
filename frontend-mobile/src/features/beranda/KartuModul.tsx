import type { ReactNode } from 'react';
import { Pressable, Text, View } from 'react-native';

import { Ikon } from '@/components/ikon';
import { useTema } from '@/context/tema';

// Satu ikon bulat dengan nama di bawahnya (dipakai untuk module maupun menu Super Admin).
export function ItemGrid({
  nama,
  ikon,
  onPress,
}: {
  nama: string;
  ikon?: string | null;
  onPress: () => void;
}) {
  const { gelap } = useTema();
  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={nama}
      className="w-1/4 items-center gap-2 px-0.5 active:opacity-70"
    >
      <View className="h-[54px] w-[54px] items-center justify-center rounded-full bg-[#e6eeff] dark:bg-[#16203b]">
        <Ikon nama={ikon} size={24} color={gelap ? '#7fb0ff' : '#2563eb'} />
      </View>
      <Text
        className="text-center text-[11px] font-semibold leading-[13px] text-[#0b1220] dark:text-[#f8fafc]"
        numberOfLines={2}
      >
        {nama}
      </Text>
    </Pressable>
  );
}

// Kartu putih (gelap di mode gelap) berjudul, berisi kisi 4 kolom.
export function KartuGrup({
  judul,
  lencana,
  children,
}: {
  judul: string;
  lencana?: string;
  children: ReactNode;
}) {
  return (
    <View className="rounded-3xl border border-[#e2e6ee] bg-white px-3.5 pb-[18px] pt-4 shadow-lg shadow-slate-900/10 dark:border-[#262c3a] dark:bg-[#10141d] dark:shadow-none">
      <View className="mb-4 flex-row items-center px-1">
        <Text className="text-base font-bold text-[#0b1220] dark:text-[#f8fafc]">{judul}</Text>
        {lencana ? (
          <View className="ml-2 rounded-[9px] bg-[#dbe7ff] px-2 py-0.5 dark:bg-[#1e2a52]">
            <Text className="text-[11px] font-bold tracking-wide text-[#1d4ed8] dark:text-[#7fb0ff]">
              {lencana}
            </Text>
          </View>
        ) : null}
      </View>
      <View className="flex-row flex-wrap gap-y-4">{children}</View>
    </View>
  );
}
