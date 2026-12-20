import type { ReactNode } from "react";
import { LoaderCircle } from "lucide-react";

type Props = {
  judul: string;
  keterangan?: string;
  aksi?: ReactNode;
  memuat?: boolean;
  kosong?: boolean;
  pesanKosong?: string;
  className?: string;
  children: ReactNode;
};

export default function KartuDashboard({
  judul,
  keterangan,
  aksi,
  memuat = false,
  kosong = false,
  pesanKosong = "Belum ada data",
  className = "",
  children,
}: Props) {
  return (
    <section className={`rounded-2xl border border-gray-200 bg-white p-5 shadow-sm ${className}`}>
      <div className="mb-3 flex items-start justify-between gap-3">
        <div className="min-w-0">
          <h2 className="font-semibold text-gray-800">{judul}</h2>
          {keterangan && <p className="mt-0.5 text-xs text-gray-500">{keterangan}</p>}
        </div>
        {aksi}
      </div>

      {memuat ? (
        <div className="flex h-48 items-center justify-center gap-2 text-sm text-gray-400">
          <LoaderCircle size={18} className="animate-spin" />
          Memuat...
        </div>
      ) : kosong ? (
        <div className="flex h-48 items-center justify-center text-sm text-gray-400">
          {pesanKosong}
        </div>
      ) : (
        children
      )}
    </section>
  );
}
