import { router, useLocalSearchParams } from 'expo-router';
import { RefreshControl, ScrollView } from 'react-native';

import { HeaderLayar } from '@/components/header-layar';
import { LatarLayar } from '@/components/latar-layar';
import { StatusLayar } from '@/components/status-layar';
import { TampilMuat } from '@/components/tampil-muat';
import type { SimpulMenu } from '@/lib/menu';

import { BarisMenu } from './BarisMenu';
import { useMenuModul } from './useMenuModul';

export default function MenuModulPage() {
  const { slug, nama } = useLocalSearchParams<{ slug: string; nama?: string }>();
  const { hasil, menyegarkan, segarkan, ulangi } = useMenuModul(slug);

  const buka = (s: SimpulMenu) =>
    router.push({ pathname: '/layar', params: { url: s.url_menu ?? '', nama: s.nama_menu } });

  return (
    <LatarLayar>
      <HeaderLayar judul={nama ?? 'Menu'} />
      <TampilMuat hasil={hasil} ulangi={ulangi}>
        {(pohon) =>
          pohon.length === 0 ? (
            <StatusLayar
              judul="Belum ada menu"
              isi="Belum ada menu di module ini yang bisa Anda buka di Android."
            />
          ) : (
            <ScrollView
              contentContainerClassName="gap-2 p-4 pt-0"
              refreshControl={<RefreshControl refreshing={menyegarkan} onRefresh={segarkan} />}
            >
              {pohon.map((s) => (
                <BarisMenu key={s.kd_menu} simpul={s} tingkat={0} onBuka={buka} />
              ))}
            </ScrollView>
          )
        }
      </TampilMuat>
    </LatarLayar>
  );
}
