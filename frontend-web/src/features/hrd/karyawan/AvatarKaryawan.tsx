"use client";

import { useState } from "react";
import { berkasDefault } from "@/src/lib/berkasDefault";

type Props = {
  url: string | null | undefined;
  nama: string;
  ukuran?: number;
};

/** Foto bulat karyawan. Memakai gambar default bila belum ada foto atau fotonya gagal dimuat. */
export default function AvatarKaryawan({ url, nama, ukuran = 40 }: Props) {
  // Yang dicatat tautan yang gagal, bukan sekadar "gagal": tautan baru (setelah Refresh) dicoba lagi
  const [gagalUrl, setGagalUrl] = useState<string | null>(null);

  const sumber = url && gagalUrl !== url ? url : berkasDefault("foto");

  return (
    // eslint-disable-next-line @next/next/no-img-element
    <img
      src={sumber}
      alt={`Foto ${nama}`}
      loading="lazy"
      width={ukuran}
      height={ukuran}
      onError={url ? () => setGagalUrl(url) : undefined}
      style={{ width: ukuran, height: ukuran }}
      className="shrink-0 rounded-full border border-gray-200 bg-gray-100 object-cover"
    />
  );
}
