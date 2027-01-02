import { useMuat } from '@/hooks/useMuat';
import { ambilModule } from '@/services/module/moduleService';

// Daftar module milik user yang sedang login.
export function useModul() {
  return useMuat(ambilModule);
}
