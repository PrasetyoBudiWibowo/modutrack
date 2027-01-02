import { Moon, Sun } from 'lucide-react-native';
import { Pressable } from 'react-native';

import { useTema } from '@/context/tema';

// Tombol bulat kecil untuk berpindah mode terang/gelap.
// pada="hero": dipakai di atas latar biru (kaca tembus pandang, ikon putih).
export function TombolTema({ pada = 'latar' }: { pada?: 'latar' | 'hero' }) {
  const { gelap, ganti } = useTema();
  const Ikon = gelap ? Sun : Moon;
  const hero = pada === 'hero';
  return (
    <Pressable
      onPress={ganti}
      accessibilityRole="button"
      accessibilityLabel={gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'}
      className={
        hero
          ? 'h-11 w-11 items-center justify-center rounded-full border border-white/35 bg-white/15'
          : 'h-11 w-11 items-center justify-center rounded-full border border-[#e2e6ee] bg-white dark:border-[#262c3a] dark:bg-[#10141d]'
      }
    >
      <Ikon size={20} color={hero ? '#ffffff' : gelap ? '#e2e8f0' : '#334155'} />
    </Pressable>
  );
}
