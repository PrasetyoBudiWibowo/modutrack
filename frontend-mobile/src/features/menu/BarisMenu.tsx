import { ChevronRight, LayoutGrid } from 'lucide-react-native';
import { Pressable, Text, View } from 'react-native';

import { Ikon } from '@/components/ikon';
import { useTema } from '@/context/tema';
import type { SimpulMenu } from '@/lib/menu';

// Satu baris menu (atau judul grup) beserta anak-anaknya.
export function BarisMenu({
  simpul,
  tingkat,
  onBuka,
}: {
  simpul: SimpulMenu;
  tingkat: number;
  onBuka: (s: SimpulMenu) => void;
}) {
  const { warna } = useTema();
  return (
    <View>
      {simpul.url_menu ? (
        <Pressable
          onPress={() => onBuka(simpul)}
          accessibilityRole="button"
          style={{ marginLeft: tingkat * 16 }}
          className="flex-row items-center gap-3 rounded-[14px] border border-[#e2e6ee] bg-white px-3.5 py-3 active:opacity-80 dark:border-[#262c3a] dark:bg-[#10141d]"
        >
          <Ikon nama={simpul.icon_menu} size={20} color={warna.tautan} />
          <Text className="flex-1 text-base text-[#0b1220] dark:text-[#f8fafc]">{simpul.nama_menu}</Text>
          <ChevronRight size={18} color={warna.ikon} />
        </Pressable>
      ) : (
        <View style={{ marginLeft: tingkat * 16 }} className="flex-row items-center gap-2 pb-1 pt-3">
          <LayoutGrid size={18} color={warna.ikon} />
          <Text className="text-[13px] font-bold uppercase tracking-wide text-[#475569] dark:text-[#a3adbf]">
            {simpul.nama_menu}
          </Text>
        </View>
      )}
      {simpul.anak.length > 0 ? (
        <View className="gap-2 pt-2">
          {simpul.anak.map((a) => (
            <BarisMenu key={a.kd_menu} simpul={a} tingkat={tingkat + 1} onBuka={onBuka} />
          ))}
        </View>
      ) : null}
    </View>
  );
}
