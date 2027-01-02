import Constants from 'expo-constants';
import { ArrowRight, Eye, EyeOff, LayoutGrid } from 'lucide-react-native';
import { useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { GlowLatar } from '@/components/glow-latar';
import { TombolTema } from '@/components/tombol-tema';
import { useSession } from '@/context/session';
import { useTema } from '@/context/tema';
import { pesanGalat } from '@/lib/galat';

const KELAS_KOLOM =
  'h-[52px] flex-row items-center rounded-2xl border border-[#e2e6ee] bg-white px-4 dark:border-[#262c3a] dark:bg-[#10141d]';
const KELAS_TEKS_KOLOM = 'flex-1 text-base text-[#0b1220] dark:text-[#f8fafc]';
const KELAS_LABEL = 'mb-2 text-sm font-semibold text-slate-800 dark:text-slate-200';

export default function LoginPage() {
  const { masuk, pemberitahuan, hapusPemberitahuan } = useSession();
  const { warna } = useTema();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [lihat, setLihat] = useState(false);
  const [memuat, setMemuat] = useState(false);
  const [galat, setGalat] = useState<string | null>(null);

  // Mengikuti aturan web: huruf besar, hanya huruf dan spasi.
  const ubahUsername = (v: string) => {
    setUsername(v.toUpperCase().replace(/[^A-Z\s]/g, ''));
    setGalat(null);
    hapusPemberitahuan();
  };

  const kirim = async () => {
    if (memuat) return;
    if (!username.trim()) {
      setGalat('Username wajib diisi.');
      return;
    }
    if (!password) {
      setGalat('Password wajib diisi.');
      return;
    }
    setMemuat(true);
    setGalat(null);
    hapusPemberitahuan();
    try {
      await masuk(username.trim(), password);
      // Setelah sukses, navigasi berpindah otomatis (rute terproteksi).
    } catch (e) {
      setGalat(pesanGalat(e));
      setMemuat(false);
    }
  };

  return (
    <View className="flex-1 bg-[#f1f3f7] dark:bg-[#05070d]">
      <GlowLatar />
      <SafeAreaView className="flex-1">
        <KeyboardAvoidingView
          className="flex-1"
          behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        >
          <ScrollView
            keyboardShouldPersistTaps="handled"
            contentContainerClassName="flex-grow px-6 pb-6 pt-6"
          >
            <View className="h-11 items-end justify-center">
              <TombolTema />
            </View>

            <View className="mt-10 h-[52px] w-[52px] items-center justify-center rounded-[14px] bg-[#2563eb] shadow-lg shadow-blue-600/50">
              <LayoutGrid size={28} color="#ffffff" />
            </View>
            <Text className="mt-5 text-[32px] font-bold leading-[38px] text-[#0b1220] dark:text-[#f8fafc]">
              Selamat datang
            </Text>
            <Text className="mt-2 text-[15px] leading-[22px] text-[#4b5565] dark:text-[#a3adbf]">
              Masuk untuk melanjutkan pekerjaan Anda.
            </Text>

            {pemberitahuan ? (
              <View className="mt-6 rounded-xl border border-info-300 bg-info-50 p-3">
                <Text className="text-info-700">{pemberitahuan}</Text>
              </View>
            ) : null}

            {galat ? (
              <View className="mt-6 rounded-xl border border-error-300 bg-error-50 p-3">
                <Text className="text-error-700">{galat}</Text>
              </View>
            ) : null}

            <View className="mt-8 gap-4">
              <View>
                <Text className={KELAS_LABEL}>Username</Text>
                <View className={KELAS_KOLOM}>
                  <TextInput
                    className={KELAS_TEKS_KOLOM}
                    value={username}
                    onChangeText={ubahUsername}
                    placeholder="Masukkan username"
                    placeholderTextColor={warna.teksSamar}
                    autoCapitalize="characters"
                    autoCorrect={false}
                    autoComplete="username"
                    maxLength={100}
                    editable={!memuat}
                    returnKeyType="next"
                  />
                </View>
              </View>

              <View>
                <Text className={KELAS_LABEL}>Password</Text>
                <View className={`${KELAS_KOLOM} pr-1`}>
                  <TextInput
                    className={KELAS_TEKS_KOLOM}
                    value={password}
                    onChangeText={(v) => {
                      setPassword(v);
                      setGalat(null);
                      hapusPemberitahuan();
                    }}
                    placeholder="Masukkan password"
                    placeholderTextColor={warna.teksSamar}
                    secureTextEntry={!lihat}
                    autoCapitalize="none"
                    autoCorrect={false}
                    autoComplete="password"
                    maxLength={255}
                    editable={!memuat}
                    returnKeyType="go"
                    onSubmitEditing={kirim}
                  />
                  <Pressable
                    onPress={() => setLihat((v) => !v)}
                    accessibilityRole="button"
                    accessibilityLabel={lihat ? 'Sembunyikan password' : 'Tampilkan password'}
                    className="h-11 w-11 items-center justify-center"
                  >
                    {lihat ? (
                      <EyeOff size={22} color={warna.ikon} />
                    ) : (
                      <Eye size={22} color={warna.ikon} />
                    )}
                  </Pressable>
                </View>
              </View>
            </View>

            <Pressable
              onPress={kirim}
              disabled={memuat}
              accessibilityRole="button"
              className={`mt-7 h-[54px] flex-row items-center justify-center gap-2 rounded-2xl bg-[#2563eb] shadow-lg shadow-blue-600/50 active:bg-[#1d55f0] ${memuat ? 'opacity-70' : ''}`}
            >
              {memuat ? <ActivityIndicator color="#ffffff" /> : null}
              <Text className="text-base font-semibold text-white">
                {memuat ? 'Memproses...' : 'Masuk'}
              </Text>
              {memuat ? null : <ArrowRight size={18} color="#ffffff" />}
            </Pressable>

            <View className="flex-1" />
            <Text className="mt-8 text-center text-[13px] text-[#64748b] dark:text-[#8b97ad]">
              Modutrack · Versi {Constants.expoConfig?.version ?? '1.0.0'} · Android
            </Text>
          </ScrollView>
        </KeyboardAvoidingView>
      </SafeAreaView>
    </View>
  );
}
