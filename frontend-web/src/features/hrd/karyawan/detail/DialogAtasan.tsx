"use client";

import { useEffect, useState } from "react";
import { toast } from "sonner";
import { LoaderCircle, Search } from "lucide-react";
import InputTanggal from "@/src/components/ui/common/InputTanggal";
import {
  cariAtasan,
  getUsulanAtasan,
  tetapkanAtasan,
  type CalonAtasan,
} from "@/service/hrd/karyawanAtasanService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { todayLocal } from "@/src/lib/format";
import { Modal, inputCls, kapitalkan, labelCls, tombolBatal, tombolUtama } from "./komponenKontrak";

type Props = { kd: string; onTutup: () => void; onSelesai: () => void };

type Pilihan = { calon: CalonAtasan; sumber: "USULAN_POHON" | "MANUAL" };

export default function DialogAtasan({ kd, onTutup, onSelesai }: Props) {
  const [usulan, setUsulan] = useState<CalonAtasan[] | null>(null);
  const [galatUsulan, setGalatUsulan] = useState(false);
  const [kata, setKata] = useState("");
  const [hasilCari, setHasilCari] = useState<CalonAtasan[] | null>(null);
  const [mencari, setMencari] = useState(false);
  const [pilihan, setPilihan] = useState<Pilihan | null>(null);
  const [mulai, setMulai] = useState(todayLocal());
  const [alasan, setAlasan] = useState("");
  const [pesan, setPesan] = useState<string | null>(null);
  const [mengirim, setMengirim] = useState(false);

  useEffect(() => {
    let batal = false;

    getUsulanAtasan(kd)
      .then((r) => {
        if (!batal) setUsulan(r.data);
      })
      .catch(() => {
        if (!batal) setGalatUsulan(true);
      });

    return () => {
      batal = true;
    };
  }, [kd]);

  const cari = async () => {
    if (kata.trim().length < 2) return setPesan("Ketik minimal 2 huruf untuk mencari");

    setPesan(null);
    setMencari(true);

    try {
      const r = await cariAtasan(kd, kata.trim());

      setHasilCari(r.data);
    } catch (error) {
      setPesan(getErrorMessage(error, "Pencarian gagal"));
    } finally {
      setMencari(false);
    }
  };

  const kirim = async () => {
    if (!pilihan) return setPesan("Pilih atasan dulu");
    if (!mulai) return setPesan("Tanggal mulai wajib diisi");

    setPesan(null);
    setMengirim(true);

    try {
      await tetapkanAtasan(kd, {
        kd_atasan: pilihan.calon.kd_karyawan,
        tgl_mulai: mulai,
        sumber: pilihan.sumber,
        alasan: alasan.trim(),
      });
      toast.success("Atasan ditetapkan");
      onSelesai();
    } catch (error) {
      setPesan(getErrorMessage(error, "Atasan gagal ditetapkan"));
      setMengirim(false);
    }
  };

  const baris = (c: CalonAtasan, sumber: Pilihan["sumber"]) => {
    const aktif = pilihan?.calon.kd_karyawan === c.kd_karyawan;

    return (
      <li key={`${sumber}-${c.kd_karyawan}`}>
        <button
          type="button"
          onClick={() => setPilihan({ calon: c, sumber })}
          disabled={mengirim}
          className={`flex w-full items-center justify-between rounded-xl border px-3 py-2 text-left
            text-sm transition ${
              aktif
                ? "border-blue-400 bg-blue-50 text-blue-800"
                : "border-gray-200 bg-white text-gray-700 hover:bg-yellow-100"
            }`}
        >
          <span className="font-medium">{c.nama_lengkap}</span>
          <span className="text-xs text-gray-500">
            {c.nomor_induk}
            {c.jabatan ? ` · ${c.jabatan}` : ""}
          </span>
        </button>
      </li>
    );
  };

  return (
    <Modal
      judul="Tetapkan atasan"
      onTutup={onTutup}
      terkunci={mengirim}
      footer={
        <>
          <button type="button" onClick={onTutup} disabled={mengirim} className={tombolBatal}>
            Batal
          </button>
          <button type="button" onClick={kirim} disabled={mengirim} className={tombolUtama}>
            {mengirim && <LoaderCircle size={16} className="animate-spin" />}
            Tetapkan
          </button>
        </>
      }
    >
      <div>
        <div className={labelCls}>Usulan dari struktur jabatan</div>
        {usulan === null && !galatUsulan ? (
          <p className="text-sm text-gray-400">Memuat usulan...</p>
        ) : galatUsulan ? (
          <p className="text-sm text-red-600">Usulan gagal dimuat. Cari manual di bawah.</p>
        ) : usulan && usulan.length > 0 ? (
          <ul className="space-y-2">{usulan.map((c) => baris(c, "USULAN_POHON"))}</ul>
        ) : (
          <p className="text-sm text-gray-400">
            Tidak ada pemegang jabatan induk. Cari manual di bawah.
          </p>
        )}
      </div>

      <div>
        <label className={labelCls}>Cari manual (nama atau nomor induk)</label>
        <div className="flex gap-2">
          <input
            value={kata}
            onChange={kapitalkan(setKata)}
            onKeyDown={(e) => {
              if (e.key === "Enter") {
                e.preventDefault();
                void cari();
              }
            }}
            disabled={mengirim}
            className={`${inputCls} uppercase`}
          />
          <button
            type="button"
            onClick={cari}
            disabled={mengirim || mencari}
            className={tombolBatal}
          >
            {mencari ? <LoaderCircle size={16} className="animate-spin" /> : <Search size={16} />}
            Cari
          </button>
        </div>

        {hasilCari &&
          (hasilCari.length === 0 ? (
            <p className="mt-2 text-sm text-gray-400">Tidak ada yang cocok</p>
          ) : (
            <ul className="mt-2 space-y-2">{hasilCari.map((c) => baris(c, "MANUAL"))}</ul>
          ))}
      </div>

      {pilihan && (
        <p className="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-700">
          Atasan dipilih: <span className="font-medium">{pilihan.calon.nama_lengkap}</span>
        </p>
      )}

      <div className="grid gap-4 sm:grid-cols-2">
        <div>
          <label className={labelCls}>Berlaku mulai</label>
          <InputTanggal value={mulai} onChange={setMulai} disabled={mengirim} />
        </div>
        <div className="sm:col-span-2">
          <label className={labelCls}>Alasan (opsional)</label>
          <textarea
            value={alasan}
            onChange={kapitalkan(setAlasan)}
            maxLength={500}
            rows={2}
            disabled={mengirim}
            className={`${inputCls} uppercase`}
          />
        </div>
      </div>

      <p className="rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-700">
        Atasan yang sedang berjalan ditutup otomatis sehari sebelum tanggal mulai ini.
      </p>

      {pesan && <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">{pesan}</p>}
    </Modal>
  );
}
