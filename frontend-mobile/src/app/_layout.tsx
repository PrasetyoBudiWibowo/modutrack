import '../../global.css';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';

import { GluestackUIProvider } from '@/components/ui/gluestack-ui-provider';
import { SessionProvider, useSession } from '@/context/session';
import { TemaProvider, useTema } from '@/context/tema';

SplashScreen.preventAutoHideAsync();

function Navigasi() {
  const { status, wajibGantiPassword } = useSession();

  useEffect(() => {
    if (status !== 'memuat') SplashScreen.hideAsync();
  }, [status]);

  // Splash tetap tampil selama token diperiksa.
  if (status === 'memuat') return null;

  const masuk = status === 'masuk';
  return (
    <Stack screenOptions={{ headerShown: false }}>
      <Stack.Protected guard={!masuk}>
        <Stack.Screen name="(auth)" />
      </Stack.Protected>
      <Stack.Protected guard={masuk && !wajibGantiPassword}>
        <Stack.Screen name="index" />
        <Stack.Screen name="modul/[slug]" />
        <Stack.Screen name="layar" />
      </Stack.Protected>
      <Stack.Protected guard={masuk && wajibGantiPassword}>
        <Stack.Screen name="ganti-password" />
      </Stack.Protected>
    </Stack>
  );
}

function Tampilan() {
  const { gelap } = useTema();
  return (
    <GluestackUIProvider mode={gelap ? 'dark' : 'light'}>
      <StatusBar style={gelap ? 'light' : 'dark'} />
      <SessionProvider>
        <Navigasi />
      </SessionProvider>
    </GluestackUIProvider>
  );
}

export default function RootLayout() {
  return (
    <TemaProvider>
      <Tampilan />
    </TemaProvider>
  );
}
