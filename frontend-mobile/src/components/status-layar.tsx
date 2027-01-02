import { Pressable, Text, View } from 'react-native';

// Tampilan tengah layar untuk kosong / galat / tanpa akses.
export function StatusLayar({
  judul,
  isi,
  tombol,
  onTombol,
}: {
  judul: string;
  isi?: string;
  tombol?: string;
  onTombol?: () => void;
}) {
  return (
    <View className="flex-1 items-center justify-center gap-3 p-8">
      <Text className="text-center text-xl font-bold text-[#0b1220] dark:text-[#f8fafc]">{judul}</Text>
      {isi ? (
        <Text className="text-center text-[#4b5565] dark:text-[#a3adbf]">{isi}</Text>
      ) : null}
      {tombol && onTombol ? (
        <Pressable
          onPress={onTombol}
          accessibilityRole="button"
          className="mt-2 h-12 items-center justify-center rounded-2xl bg-[#2563eb] px-8 active:bg-[#1d55f0]"
        >
          <Text className="text-base font-semibold text-white">{tombol}</Text>
        </Pressable>
      ) : null}
    </View>
  );
}

export const TANPA_AKSES = {
  judul: 'Anda belum memiliki akses',
  isi: 'Akses ke bagian ini belum diberikan atau sudah dicabut. Hubungi administrator bila Anda merasa perlu akses.',
};
