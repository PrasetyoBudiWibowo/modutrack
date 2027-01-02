import { useEffect, useState } from "react";

import { ambilFotoDataUri } from "@/services/profil/profilService";

export function useFoto(ada: boolean, userName: string): string | null {
  const [foto, setFoto] = useState<{ untuk: string; uri: string } | null>(null);

  useEffect(() => {
    if (!ada || !userName) return;
    let batal = false;
    ambilFotoDataUri().then((uri) => {
      if (!batal && uri) setFoto({ untuk: userName, uri });
    });
    return () => {
      batal = true;
    };
  }, [ada, userName]);

  return foto && foto.untuk === userName ? foto.uri : null;
}
