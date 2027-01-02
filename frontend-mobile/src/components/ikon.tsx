import {
  BookOpen,
  Briefcase,
  Building2,
  CalendarDays,
  ChartColumn,
  Clock,
  FileText,
  Folder,
  FolderLock,
  House,
  IdCard,
  LayoutGrid,
  Layers,
  Network,
  Menu,
  Settings,
  ShieldCheck,
  SlidersHorizontal,
  Truck,
  User,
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
  truck: Truck,
  book: BookOpen,
  bookopen: BookOpen,
  chartcolumn: ChartColumn,
  chartnoaxescolumn: ChartColumn,
  barchart: ChartColumn,
  barchart3: ChartColumn,
  building2: Building2,
  briefcase: Briefcase,
  menu: Menu,
  user: User,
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
