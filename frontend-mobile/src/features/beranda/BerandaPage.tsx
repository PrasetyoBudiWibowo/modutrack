import { router } from "expo-router";
import { GlowLatar } from "@/components/glow-latar";
import {
  Pressable,
  RefreshControl,
  ScrollView,
  Text,
  View,
} from "react-native";

import { StatusLayar } from "@/components/status-layar";
import { TampilMuat } from "@/components/tampil-muat";
import { useSession } from "@/context/session";
import { useProfil } from "@/hooks/useProfil";
import { slugModule } from "@/lib/menu";

import { ItemGrid, KartuGrup } from "./KartuModul";
import { KepalaProfil } from "./KepalaProfil";
import { MENU_SUPER_ADMIN } from "./menuSuperAdmin";
import { useModul } from "./useModul";

export default function BerandaPage() {
  const { user, keluar } = useSession();
  const profil = useProfil();
  const { hasil, menyegarkan, galatSegar, segarkan, ulangi } = useModul();

  return (
    <View className="flex-1 bg-[#f1f3f7] dark:bg-[#05070d]">
      <GlowLatar tinggi={320} />
      <ScrollView
        contentContainerClassName="flex-grow pb-8"
        refreshControl={
          <RefreshControl
            refreshing={menyegarkan}
            onRefresh={segarkan}
            progressViewOffset={40}
          />
        }>
        <KepalaProfil user={user} profil={profil} />

        <View className="mt-3.5 min-h-[220px] gap-3.5 px-4">
          <TampilMuat hasil={hasil} ulangi={ulangi}>
            {(data) => (
              <>
                {galatSegar ? (
                  <View className="rounded-xl border border-error-300 bg-error-50 p-3">
                    <Text className="text-error-700">{galatSegar}</Text>
                  </View>
                ) : null}

                {data.modules.length === 0 ? (
                  <StatusLayar
                    judul="Belum ada module"
                    isi="Akun Anda belum diberi akses ke module apa pun. Hubungi administrator."
                  />
                ) : (
                  <KartuGrup judul="Modul">
                    {data.modules.map((m) => (
                      <ItemGrid
                        key={m.kd_module}
                        nama={m.nama_module}
                        ikon={m.icon_module}
                        onPress={() =>
                          router.push({
                            pathname: "/modul/[slug]",
                            params: {
                              slug: slugModule(m.url_module),
                              nama: m.nama_module,
                            },
                          })
                        }
                      />
                    ))}
                  </KartuGrup>
                )}

                {data.is_super_admin ? (
                  <KartuGrup judul="Khusus Super Admin" lencana="SUPER ADMIN">
                    {MENU_SUPER_ADMIN.map((m) => (
                      <ItemGrid
                        key={m.url}
                        nama={m.nama}
                        ikon={m.ikon}
                        onPress={() =>
                          router.push({
                            pathname: "/layar",
                            params: { url: m.url, nama: m.nama },
                          })
                        }
                      />
                    ))}
                  </KartuGrup>
                ) : null}
              </>
            )}
          </TampilMuat>
        </View>

        {/* Sementara, sampai layar Profil dibuat (tahap 4.6). */}
        <Pressable
          onPress={keluar}
          accessibilityRole="button"
          className="mx-5 mt-6 h-12 items-center justify-center rounded-full border border-[#e2e6ee] bg-white active:opacity-80 dark:border-[#262c3a] dark:bg-[#10141d]">
          <Text className="text-sm font-semibold text-[#1d4ed8] dark:text-[#7fb0ff]">
            Keluar
          </Text>
        </Pressable>
      </ScrollView>
    </View>
  );
}
