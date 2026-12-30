import { redirect } from "next/navigation";
import { urlBerandaModule } from "@/src/lib/rute";

// /hrd (tanpa halaman) dialihkan ke beranda modul
export default async function Page({ params }: { params: Promise<{ module: string }> }) {
  const { module } = await params;
  redirect(urlBerandaModule(module));
}
