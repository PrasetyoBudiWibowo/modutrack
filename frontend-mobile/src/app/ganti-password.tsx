import { Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Button, ButtonText } from '@/components/ui/button';
import { useSession } from '@/context/session';

// Tempat layar ganti password wajib (tahap 4.6). Sementara hanya memberi tahu dan menyediakan Keluar.
export default function GantiPassword() {
  const { keluar } = useSession();
  return (
    <SafeAreaView className="flex-1 bg-background-0">
      <View className="flex-1 justify-center gap-4 p-6">
        <Text className="text-2xl font-bold text-typography-900">Password harus diganti</Text>
        <Text className="text-typography-700">
          Akun Anda wajib mengganti password sebelum dipakai. Layar ganti password di aplikasi
          sedang disiapkan; untuk sementara silakan ganti password lewat versi web.
        </Text>
        <Button action="secondary" variant="outline" onPress={keluar}>
          <ButtonText>Keluar</ButtonText>
        </Button>
      </View>
    </SafeAreaView>
  );
}
