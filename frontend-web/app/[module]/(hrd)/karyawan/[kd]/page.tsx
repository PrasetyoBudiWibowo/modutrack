import { Suspense } from "react";
import KaryawanDetailPage from "@/src/features/hrd/karyawan/detail/KaryawanDetailPage";

export default function Page() {
  return (
    <Suspense fallback={null}>
      <KaryawanDetailPage />
    </Suspense>
  );
}
