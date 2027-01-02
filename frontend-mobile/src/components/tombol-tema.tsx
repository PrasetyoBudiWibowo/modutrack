import { Moon, Sun } from 'lucide-react-native';
import { Pressable } from 'react-native';

import { useTema } from '@/context/tema';

// Tombol bulat kecil untuk berpindah mode terang/gelap.
export function TombolTema() {
  const { gelap, ganti } = useTema();
  const Ikon = gelap ? Sun : Moon;
  return (
    <Pressable
      onPress={ganti}
      accessibilityRole="button"
      accessibilityLabel={gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'}
      className="h-11 w-11 items-center justify-center rounded-full border border-[#e2e6ee] bg-white dark:border-[#262c3a] dark:bg-[#10141d]"
    >
      <Ikon size={20} color={gelap ? '#e2e8f0' : '#334155'} />
    </Pressable>
  );
}
