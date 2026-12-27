"use client";

import { useState } from "react";
import { toast } from "sonner";
import { LoaderCircle } from "lucide-react";
import type { IdentitasKaryawan } from "@/service/hrd/karyawanDetailService";
import { ubahIdentitas, type Muatan } from "@/service/hrd/karyawanRincianService";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { Field, inputCls } from "../draft/FieldDraft";
import NpwpInput from "../draft/NpwpInput";
import { Modal, tombolBatal, tombolUtama } from "./komponenKontrak";

type Props = {
  kd: string;
  identitas: IdentitasKaryawan | null;
  onTutup: () => void;
  onSelesai: () => void;
};

type Kolom = keyof Omit<IdentitasKaryawan, "masa_berlaku_paspor">;

const DAFTAR: { k: Kolom; label: string; hint?: string }[] = [
  {
    k: "no_ktp",
    label: "Nomor KTP (NIK)",
    hint: "16 digit. Tidak boleh sama dengan karyawan lain.",
  },
  { k: "no_kk", label: "Nomor KK", hint: "16 digit." },
  { k: "no_npwp", label: "NPWP", hint: "Isi angkanya saja." },
  { k: "no_bpjs_kesehatan", label: "BPJS Kesehatan", hint: "8 sampai 20 digit." },
  { k: "no_bpjs_ketenagakerjaan", label: "BPJS Ketenagakerjaan", hint: "8 sampai 20 digit." },
  { k: "no_paspor", label: "Nomor paspor", hint: "6 sampai 12 huruf atau angka." },
];

const MAKS: Record<Kolom, number> = {
  no_ktp: 16,
  no_kk: 16,
  no_npwp: 30,
  no_bpjs_kesehatan: 20,
  no_bpjs_ketenagakerjaan: 20,
  no_paspor: 12,
};

const KOSONG: Record<Kolom, string> = {
  no_ktp: "",
  no_kk: "",
  no_npwp: "",
  no_bpjs_kesehatan: "",
  no_bpjs_ketenagakerjaan: "",
  no_paspor: "",
};

export default function DialogIdentitas({ kd, identitas, onTutup, onSelesai }: Props) {
  // Nomor lama tidak pernah dikirim ke browser. Kolom kosong = tidak diubah.
  const [baru, setBaru] = useState<Record<Kolom, string>>(KOSONG);
  const [hapus, setHapus] = useState<Set<Kolom>>(new Set());
  const [berlaku, setBerlaku] = useState(identitas?.masa_berlaku_paspor ?? "");
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  const isi = (k: Kolom, v: string) => {
    setBaru((l) => ({ ...l, [k]: v }));

    if (v !== "") {
      setHapus((l) => {
        const s = new Set(l);

        s.delete(k);
        return s;
      });
    }
  };

  const gantiHapus = (k: Kolom) => {
    setHapus((l) => {
      const s = new Set(l);

      if (s.has(k)) s.delete(k);
      else s.add(k);

      return s;
    });
    setBaru((l) => ({ ...l, [k]: "" }));
  };

  const kirim = async () => {
    const muatan: Muatan = {};

    for (const { k } of DAFTAR) {
      if (hapus.has(k)) muatan[k] = null;
      else if (baru[k] !== "") muatan[k] = baru[k];
    }

    const berlakuLama = identitas?.masa_berlaku_paspor ?? "";

    if (berlaku !== berlakuLama) muatan.masa_berlaku_paspor = berlaku === "" ? null : berlaku;

    if (Object.keys(muatan).length === 0) return setPesan("Tidak ada perubahan data");

    const salah = (() => {
      const angka = (k: Kolom) => baru[k].replace(/\D/g, "");

      if (baru.no_ktp !== "" && angka("no_ktp").length !== 16) return "Nomor KTP harus 16 digit";
      if (baru.no_kk !== "" && angka("no_kk").length !== 16) return "Nomor KK harus 16 digit";

      for (const k of ["no_bpjs_kesehatan", "no_bpjs_ketenagakerjaan"] as const) {
        if (baru[k] !== "" && (baru[k].length < 8 || baru[k].length > 20)) {
          return "Nomor BPJS harus 8 sampai 20 digit";
        }
      }

      if (baru.no_paspor !== "" && !/^[A-Z0-9]{6,12}$/.test(baru.no_paspor)) {
        return "Nomor paspor harus 6 sampai 12 huruf atau angka";
      }

      return null;
    })();

    if (salah) return setPesan(salah);

    setPesan(null);
    setMengirim(true);

    try {
      await ubahIdentitas(kd, muatan);
      toast.success("Identitas disimpan");
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Identitas gagal disimpan"));
      setMengirim(false);
    }
  };

  return (
    <Modal
      judul="Ubah identitas"
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button type="button" onClick={kirim} disabled={mengirim} className={tombolUtama}>
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Simpan
          </button>
        </>
      }
    >
      <p className="rounded-xl bg-blue-50 px-3 py-2 text-xs text-blue-700">
        Nomor yang sudah tersimpan tidak ditampilkan utuh. Isi hanya kolom yang ingin diganti; kolom
        yang dibiarkan kosong tidak berubah.
      </p>

      <div className="grid gap-4 sm:grid-cols-2">
        {DAFTAR.map(({ k, label, hint }) => {
          const lama = identitas?.[k] ?? null;
          const dihapus = hapus.has(k);

          const kolom =
            k === "no_npwp" ? (
              <NpwpInput value={baru[k]} onChange={(v) => isi(k, v)} />
            ) : (
              <input
                className={inputCls}
                inputMode={k === "no_paspor" ? "text" : "numeric"}
                disabled={dihapus}
                value={baru[k]}
                maxLength={MAKS[k]}
                placeholder={lama ?? ""}
                onChange={(e) =>
                  isi(
                    k,
                    k === "no_paspor"
                      ? e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, "")
                      : e.target.value.replace(/\D/g, "").slice(0, MAKS[k]),
                  )
                }
              />
            );

          return (
            <div key={k} className="space-y-1">
              <Field label={label} hint={dihapus ? "Nomor ini akan dihapus saat disimpan." : hint}>
                {kolom}
              </Field>

              {lama && (
                <div className="flex items-center gap-2 text-xs text-gray-500">
                  <span>
                    Saat ini: <span className="font-mono">{lama}</span>
                  </span>
                  <button
                    type="button"
                    onClick={() => gantiHapus(k)}
                    className="font-medium text-red-600 transition hover:underline"
                  >
                    {dihapus ? "Batal hapus" : "Hapus nomor"}
                  </button>
                </div>
              )}
            </div>
          );
        })}

        <Field label="Masa berlaku paspor">
          <InputTanggal value={berlaku} onChange={setBerlaku} />
        </Field>
      </div>

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
