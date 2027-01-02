import {
  Briefcase,
  Building2,
  Network,
  ShieldCheck,
  User,
} from "lucide-react-native";
import type { ComponentType } from "react";
import { useState } from "react";
import { Image, StyleSheet, Text, View } from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import Svg, { Defs, LinearGradient, Rect, Stop } from "react-native-svg";

import { TombolTema } from "@/components/tombol-tema";
import { useTema } from "@/context/tema";
import { namaLevel } from "@/lib/user";
import type { UserSesi } from "@/services/auth/authService";
import { useFoto } from "@/hooks/useFoto";
import type { Profil } from "@/services/profil/profilService";

const PUTIH_SAMAR = "rgba(255,255,255,0.85)";

function Baris({
  Ikon,
  teks,
}: {
  Ikon: ComponentType<{ size?: number; color?: string }>;
  teks: string;
}) {
  return (
    <View className="flex-row items-center gap-1.5">
      <Ikon size={13} color={PUTIH_SAMAR} />
      <Text
        className="flex-1 text-[12.5px] leading-[18px] text-white/85"
        numberOfLines={1}>
        {teks}
      </Text>
    </View>
  );
}

export function KepalaProfil({
  user,
  profil,
}: {
  user: UserSesi | null;
  profil: Profil | null;
}) {
  const { gelap } = useTema();
  const { top } = useSafeAreaInsets();
  const [fotoGagal, setFotoGagal] = useState(false);

  const namaAkun = user?.user_name ?? "";
  const nama = profil?.nama_tampil || namaAkun;
  const adaKaryawan = Boolean(profil?.punya_karyawan && profil?.nama_tampil);
  const fotoUri = useFoto(Boolean(profil?.ada_foto), namaAkun);
  const tampilFoto = Boolean(fotoUri) && !fotoGagal;

  // Gradasi agak transparan: sorotan di belakangnya tetap terlihat tembus.
  const warnaAwal = gelap ? "#0b1a45" : "#1d4ed8";
  const warnaTengah = gelap ? "#13297a" : "#3b82f6";
  const warnaAkhir = gelap ? "#1e3a9e" : "#22b6e6";

  return (
    <View
      className="mx-4 overflow-hidden rounded-[28px] border border-white/25"
      style={{ marginTop: top + 12 }}>
      <View style={StyleSheet.absoluteFill} pointerEvents="none">
        <Svg
          width="100%"
          height="100%"
          viewBox="0 0 100 100"
          preserveAspectRatio="none">
          <Defs>
            <LinearGradient id="hero" x1="0" y1="0" x2="1" y2="1">
              <Stop offset="0" stopColor={warnaAwal} stopOpacity={0.78} />
              <Stop offset="0.6" stopColor={warnaTengah} stopOpacity={0.85} />
              <Stop offset="1" stopColor={warnaAkhir} stopOpacity={0.9} />
            </LinearGradient>
          </Defs>
          <Rect x="0" y="0" width="100" height="100" fill="url(#hero)" />
        </Svg>
      </View>

      <View className="flex-row items-start gap-3.5 p-4">
        <View className="h-[68px] w-[68px] items-center justify-center overflow-hidden rounded-full border-2 border-white/55 bg-white/20">
          {tampilFoto ? (
            <Image
              source={{ uri: fotoUri ?? undefined }}
              style={{ width: 64, height: 64 }}
              resizeMode="cover"
              onError={() => setFotoGagal(true)}
              accessibilityLabel="Foto Anda"
            />
          ) : (
            <User size={34} color="#ffffff" />
          )}
        </View>

        <View className="min-w-0 flex-1">
          <Text
            className="text-[19px] font-bold leading-6 text-white"
            numberOfLines={2}>
            {nama}
          </Text>
          <View className="h-1" />
          {adaKaryawan ? (
            <>
              {profil?.divisi ? (
                <Baris Ikon={Building2} teks={profil.divisi} />
              ) : null}
              {profil?.departemen ? (
                <Baris Ikon={Network} teks={profil.departemen} />
              ) : null}
              {profil?.jabatan ? (
                <Baris Ikon={Briefcase} teks={profil.jabatan} />
              ) : null}
            </>
          ) : (
            <Baris
              Ikon={ShieldCheck}
              teks={profil?.level || namaLevel(user?.level_user) || "Pengguna"}
            />
          )}
        </View>

        <TombolTema pada="hero" />
      </View>
    </View>
  );
}
