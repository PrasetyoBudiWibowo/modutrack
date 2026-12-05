"use client";

import { useEffect, useState } from "react";
import { getKebijakanPassword } from "@/service/keamanan/kebijakanPasswordService";
import {
  KEBIJAKAN_PASSWORD_BAWAAN,
  type KebijakanPassword,
} from "@/src/lib/aturanPassword";

// null selama kebijakan masih dimuat
export const useKebijakanPassword = (): KebijakanPassword | null => {
  const [kebijakan, setKebijakan] = useState<KebijakanPassword | null>(null);

  useEffect(() => {
    let active = true;

    getKebijakanPassword()
      .then((res) => {
        if (!active) return;
        setKebijakan(
          (res.data as KebijakanPassword) ?? KEBIJAKAN_PASSWORD_BAWAAN,
        );
      })
      .catch(() => {
        if (active) setKebijakan(KEBIJAKAN_PASSWORD_BAWAAN);
      });

    return () => {
      active = false;
    };
  }, []);

  return kebijakan;
};
