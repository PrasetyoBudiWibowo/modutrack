import { useEffect, useState } from 'react';

import { ambilProfil } from '@/services/profil/profilService';
import type { Profil } from '@/services/profil/profilService';

// Profil milik user yang login. null selama memuat atau bila tidak tersedia.
export function useProfil(): Profil | null {
  const [profil, setProfil] = useState<Profil | null>(null);

  useEffect(() => {
    let batal = false;
    ambilProfil().then((p) => {
      if (!batal) setProfil(p);
    });
    return () => {
      batal = true;
    };
  }, []);

  return profil;
}
