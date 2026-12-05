"use client";

import { ReactNode, useEffect } from "react";
import { usePathname, useRouter } from "next/navigation";
import { LoaderCircle } from "lucide-react";
import { useAuthStore } from "@/src/store/auth/authStore";

const LEVEL_SUPER_ADMIN_ID = 1;

// Halaman di grup admin yang boleh dibuka semua level (pemilihan module)
const HALAMAN_UNTUK_SEMUA_LEVEL = ["/dashboard"];

export default function PenjagaHalamanAdmin({
  children,
}: {
  children: ReactNode;
}) {
  const pathname = usePathname();
  const router = useRouter();
  const { sessionUser, loadingSession } = useAuthStore();

  const untukSemuaLevel = HALAMAN_UNTUK_SEMUA_LEVEL.includes(pathname);
  const bolehMasuk =
    untukSemuaLevel || sessionUser?.level_user_id === LEVEL_SUPER_ADMIN_ID;
  const harusDialihkan = !bolehMasuk && !loadingSession && !!sessionUser;

  useEffect(() => {
    if (harusDialihkan) router.replace("/dashboard");
  }, [harusDialihkan, router]);

  if (!bolehMasuk) {
    return loadingSession || harusDialihkan ? (
      <div className="flex items-center justify-center gap-2 py-20 text-sm text-gray-500">
        <LoaderCircle size={18} className="animate-spin" />
        <span>Memeriksa akses...</span>
      </div>
    ) : null;
  }

  return <>{children}</>;
}
