"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { BarProgres, Modal, PemilihPdf, tombolBatal, tombolUtama } from "./komponenKontrak";
import {
  unggahSkPenempatan,
  useKategoriSkPenempatan,
  type DokumenPenempatanTertunda,
} from "./komponenPenempatan";

type Props = {
  kd: string;
  tujuan: DokumenPenempatanTertunda;
  onTutup: () => void;
  onSelesai: () => void;
};

export default function DialogSkPenempatan({ kd, tujuan, onTutup, onSelesai }: Props) {
  const kategori = useKategoriSkPenempatan(kd);

  const [file, setFile] = useState<File | null>(null);
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengunggah, setMengunggah] = useState(false);
  const [progres, setProgres] = useState(0);

  const kirim = async () => {
    if (!file) return setPesan("Pilih file PDF dulu");
    if (!kategori.kdKategori) return setPesan("Kategori berkas SK tidak tersedia");

    setPesan(null);
    setProgres(0);
    setMengunggah(true);

    try {
      await unggahSkPenempatan(kd, kategori.kdKategori, tujuan, file, setProgres);
      toast.success("SK diunggah");
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "SK gagal diunggah"));
      setMengunggah(false);
    }
  };

  return (
    <Modal
      judul="Unggah SK penempatan"
      onTutup={onTutup}
      terkunci={mengunggah}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengunggah} className={tombolBatal}>
            {tujuan.pesan ? "Nanti saja" : "Batal"}
          </button>
          <button
            type="button"
            onClick={kirim}
            disabled={mengunggah || kategori.memuat}
            className={tombolUtama}
          >
            {mengunggah && <LoaderCircle size={16} className="animate-spin" />}
            Unggah
          </button>
        </>
      }
    >
      {tujuan.pesan && (
        <p className="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">
          Penempatan sudah tersimpan, tetapi SK-nya belum terunggah: {tujuan.pesan}. Pilih file lalu
          coba lagi, atau unggah nanti dari tab Penempatan.
        </p>
      )}

      <div className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
        <div className="text-xs text-gray-500">Untuk penempatan</div>
        <div className="font-medium">{tujuan.judul}</div>
      </div>

      <PemilihPdf
        file={file}
        batas={kategori.batas}
        disabled={mengunggah}
        onPilih={(f, salah) => {
          setFile(f);
          setPesan(salah);
        }}
      />

      {kategori.galat && (
        <p className="text-xs text-red-600">
          {kategori.galat}{" "}
          <button type="button" onClick={kategori.muatUlang} className="underline">
            Coba lagi
          </button>
        </p>
      )}

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}

      {mengunggah && <BarProgres persen={progres} />}
    </Modal>
  );
}
