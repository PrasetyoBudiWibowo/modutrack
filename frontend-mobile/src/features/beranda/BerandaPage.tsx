import { Pressable, RefreshControl, ScrollView, Text, View } from 'react-native';

import { LatarLayar } from '@/components/latar-layar';
import { StatusLayar } from '@/components/status-layar';
import { TampilMuat } from '@/components/tampil-muat';
import { TombolTema } from '@/components/tombol-tema';
import { useSession } from '@/context/session';
import { namaLevel } from '@/lib/user';

import { KartuModul } from './KartuModul';
import { useModul } from './useModul';

export default function BerandaPage() {
  const { user, keluar } = useSession();
  const { hasil, menyegarkan, galatSegar, segarkan, ulangi } = useModul();

  return (
    <LatarLayar>
      <View className="flex-row items-center gap-2.5 px-6 pb-2 pt-6">
        <View className="flex-1 pr-1">
          <Text className="text-[15px] text-[#4b5565] dark:text-[#a3adbf]">Halo,</Text>
          <Text
            className="text-[26px] font-bold leading-8 text-[#0b1220] dark:text-[#f8fafc]"
            numberOfLines={1}
          >
            {user?.user_name}
          </Text>
          <Text className="text-[13px] text-[#64748b] dark:text-[#8b97ad]" numberOfLines={1}>
            {namaLevel(user?.level_user)}
          </Text>
        </View>
        <TombolTema />
        <Pressable
          onPress={keluar}
          accessibilityRole="button"
          className="h-11 items-center justify-center rounded-full border border-[#e2e6ee] bg-white px-4 dark:border-[#262c3a] dark:bg-[#10141d]"
        >
          <Text className="text-sm font-semibold text-[#1d4ed8] dark:text-[#7fb0ff]">Keluar</Text>
        </Pressable>
      </View>

      <TampilMuat hasil={hasil} ulangi={ulangi}>
        {(data) => (
          <ScrollView
            contentContainerClassName="gap-3 p-6 pt-5 flex-grow"
            refreshControl={<RefreshControl refreshing={menyegarkan} onRefresh={segarkan} />}
          >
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
              data.modules.map((m) => <KartuModul key={m.kd_module} modul={m} />)
            )}
          </ScrollView>
        )}
      </TampilMuat>
    </LatarLayar>
  );
}
