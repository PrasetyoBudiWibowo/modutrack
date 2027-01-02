import { useCallback } from 'react';

import { useMuat } from '@/hooks/useMuat';
import { bangunPohon } from '@/lib/menu';
import { ambilMenu } from '@/services/module/moduleService';

// Menu sebuah module sebagai pohon (grup > menu), siap ditampilkan.
export function useMenuModul(slug: string) {
  const ambil = useCallback(async () => bangunPohon((await ambilMenu(slug)).menus ?? []), [slug]);
  return useMuat(ambil);
}
