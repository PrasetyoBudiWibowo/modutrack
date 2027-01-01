import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { Button, ButtonSpinner, ButtonText } from '@/components/ui/button';
import { Input, InputField, InputSlot } from '@/components/ui/input';
import { useSession } from '@/context/session';
import { pesanGalat } from '@/services/galat';

export default function Login() {
  const { masuk, pemberitahuan, hapusPemberitahuan } = useSession();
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
    <SafeAreaView className="flex-1 bg-background-0">
      <KeyboardAvoidingView
        className="flex-1"
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          keyboardShouldPersistTaps="handled"
          contentContainerClassName="flex-grow justify-center p-6 gap-5"
        >
          <View className="gap-1">
            <Text className="text-4xl font-bold text-primary-600">Modutrack</Text>
            <Text className="text-base text-typography-600">Masuk untuk melanjutkan</Text>
          </View>

          {pemberitahuan ? (
            <View className="rounded-lg border border-info-300 bg-info-50 p-3">
              <Text className="text-info-700">{pemberitahuan}</Text>
            </View>
          ) : null}

          {galat ? (
            <View className="rounded-lg border border-error-300 bg-error-50 p-3">
              <Text className="text-error-700">{galat}</Text>
            </View>
          ) : null}

          <View className="gap-2">
            <Text className="font-semibold text-typography-800">Username</Text>
            <Input size="lg" isDisabled={memuat}>
              <InputField
                value={username}
                onChangeText={ubahUsername}
                placeholder="Masukkan username"
                autoCapitalize="characters"
                autoCorrect={false}
                autoComplete="username"
                maxLength={100}
                returnKeyType="next"
              />
            </Input>
          </View>

          <View className="gap-2">
            <Text className="font-semibold text-typography-800">Password</Text>
            <Input size="lg" isDisabled={memuat}>
              <InputField
                value={password}
                onChangeText={(v: string) => {
                  setPassword(v);
                  setGalat(null);
                  hapusPemberitahuan();
                }}
                placeholder="Masukkan password"
                type={lihat ? 'text' : 'password'}
                autoCapitalize="none"
                autoCorrect={false}
                autoComplete="password"
                maxLength={255}
                returnKeyType="go"
                onSubmitEditing={kirim}
              />
              <InputSlot className="pr-3">
                <Pressable onPress={() => setLihat((v) => !v)} hitSlop={8}>
                  <Text className="font-semibold text-primary-600">
                    {lihat ? 'Sembunyikan' : 'Lihat'}
                  </Text>
                </Pressable>
              </InputSlot>
            </Input>
          </View>

          <Button size="lg" action="primary" onPress={kirim} isDisabled={memuat}>
            {memuat ? <ButtonSpinner color="#ffffff" /> : null}
            <ButtonText>{memuat ? 'Memproses...' : 'Masuk'}</ButtonText>
          </Button>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}
