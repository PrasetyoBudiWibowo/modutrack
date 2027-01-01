import { Text, View } from 'react-native';

import { Button, ButtonText } from '@/components/ui/button';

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
      <Text className="text-center text-xl font-bold text-typography-900">{judul}</Text>
      {isi ? <Text className="text-center text-typography-600">{isi}</Text> : null}
      {tombol && onTombol ? (
        <Button action="primary" variant="outline" onPress={onTombol}>
          <ButtonText>{tombol}</ButtonText>
        </Button>
      ) : null}
    </View>
  );
}

export const TANPA_AKSES = {
  judul: 'Anda belum memiliki akses',
  isi: 'Akses ke bagian ini belum diberikan atau sudah dicabut. Hubungi administrator bila Anda merasa perlu akses.',
};
