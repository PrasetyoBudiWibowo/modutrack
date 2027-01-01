import {
  CalendarDays,
  Clock,
  FileText,
  Folder,
  FolderLock,
  House,
  IdCard,
  LayoutGrid,
  Layers,
  Network,
  Settings,
  ShieldCheck,
  SlidersHorizontal,
  UserCog,
  Users,
} from 'lucide-react-native';
import type { ComponentType } from 'react';

type PropsIkon = { size?: number; color?: string };

const DAFTAR: Record<string, ComponentType<PropsIkon>> = {
  users: Users,
  usercog: UserCog,
  idcard: IdCard,
  network: Network,
  layers: Layers,
  clock: Clock,
  calendardays: CalendarDays,
  folderlock: FolderLock,
  shieldcheck: ShieldCheck,
  slidershorizontal: SlidersHorizontal,
  settings: Settings,
  filetext: FileText,
  folder: Folder,
  home: House,
  house: House,
};

// Ikon dari server bernama gaya Lucide (kadang huruf kecil): dicari tanpa peka huruf besar/kecil.
export function Ikon({
  nama,
  fallback = LayoutGrid,
  ...props
}: { nama?: string | null; fallback?: ComponentType<PropsIkon> } & PropsIkon) {
  const kunci = (nama ?? '').replace(/[^A-Za-z0-9]/g, '').toLowerCase();
  const Komponen = DAFTAR[kunci] ?? fallback;
  return <Komponen {...props} />;
}
