import Svg, { Defs, RadialGradient, Rect, Stop } from 'react-native-svg';

import { useTema } from '@/context/tema';

// Sorotan cahaya biru dan tosca di bagian atas layar.
export function GlowLatar({ tinggi = 320 }: { tinggi?: number }) {
  const { warna } = useTema();
  return (
    <Svg width="100%" height={tinggi} style={{ position: 'absolute', top: 0, left: 0 }} pointerEvents="none">
      <Defs>
        <RadialGradient id="glowA" cx="0.15" cy="0" rx="0.7" ry="0.9">
          <Stop offset="0" stopColor={warna.glowA} stopOpacity={warna.glowAOpasitas} />
          <Stop offset="1" stopColor={warna.glowA} stopOpacity={0} />
        </RadialGradient>
        <RadialGradient id="glowB" cx="0.95" cy="0.05" rx="0.6" ry="0.8">
          <Stop offset="0" stopColor={warna.glowB} stopOpacity={warna.glowBOpasitas} />
          <Stop offset="1" stopColor={warna.glowB} stopOpacity={0} />
        </RadialGradient>
      </Defs>
      <Rect x="0" y="0" width="100%" height="100%" fill="url(#glowA)" />
      <Rect x="0" y="0" width="100%" height="100%" fill="url(#glowB)" />
    </Svg>
  );
}
