"use client";

import { urlHalaman } from "@/src/lib/rute";
import { useEffect, useState, type FormEvent } from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import axios from "axios";
import Swal from "sweetalert2";
import { toast } from "sonner";
import {
  AlertCircle,
  ArrowLeft,
  Check,
  CircleCheck,
  CloudOff,
  LoaderCircle,
  RefreshCcw,
} from "lucide-react";
import {
  bukaDraftKaryawan,
  buangDraftKaryawan,
  type DraftDetail,
} from "@/service/hrd/karyawanDraftService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { LANGKAH, LANGKAH_TERAKHIR, langkahTerisi } from "./langkahDraft";
import { useFotoDraft } from "./useFotoDraft";
import { useSimpanOtomatis, type StatusSimpan } from "./useSimpanOtomatis";
import LangkahDataUmum from "./LangkahDataUmum";
import LangkahFoto from "./LangkahFoto";
import LangkahProfilIdentitas from "./LangkahProfilIdentitas";
import LangkahAlamat from "./LangkahAlamat";
import LangkahKeluarga from "./LangkahKeluarga";
import LangkahKontrakPenempatan from "./LangkahKontrakPenempatan";
import LangkahPendidikanPengalaman from "./LangkahPendidikanPengalaman";
import LangkahRekening from "./LangkahRekening";
import LangkahTinjau from "./LangkahTinjau";

function Pemuat() {
  return (
    <div className="flex items-center justify-center gap-2 py-24 text-gray-500">
      <LoaderCircle size={20} className="animate-spin" />
      <span>Memuat data...</span>
    </div>
  );
}

function Indikator({ status, jam }: { status: StatusSimpan; jam: string }) {
  switch (status) {
    case "menyimpan":
      return (
        <span className="inline-flex items-center gap-1.5 text-gray-500">
          <LoaderCircle size={14} className="animate-spin" />
          Menyimpan...
        </span>
      );
    case "belum":
      return <span className="text-gray-500">Perubahan belum tersimpan</span>;
    case "gagal":
      return (
        <span className="inline-flex items-center gap-1.5 text-red-600">
          <CloudOff size={14} />
          Gagal menyimpan
        </span>
      );
    case "bentrok":
      return <span className="text-red-600">Draft berubah di tempat lain</span>;
    case "selesai":
      return <span className="text-gray-500">Selesai</span>;
    default:
      return (
        <span className="inline-flex items-center gap-1.5 text-green-600">
          <CircleCheck size={14} />
          Tersimpan {jam}
        </span>
      );
  }
}

function kapitalkanKetikan(e: FormEvent<HTMLElement>) {
  const el = e.target;
  const input = el instanceof HTMLInputElement;

  if (!input && !(el instanceof HTMLTextAreaElement)) return;
  if (input && el.type !== "text" && el.type !== "search") return;
  if (el.dataset.tanpaKapital !== undefined) return;

  const atas = el.value.toUpperCase();
  if (atas === el.value) return;

  const { selectionStart: awal, selectionEnd: akhir } = el;

  const proto = input ? HTMLInputElement.prototype : HTMLTextAreaElement.prototype;
  Object.getOwnPropertyDescriptor(proto, "value")?.set?.call(el, atas);

  if (awal !== null && akhir !== null) el.setSelectionRange(awal, akhir);
}

function Wizard({ draft }: { draft: DraftDetail }) {
  const { module } = useParams<{ module: string }>();
  const router = useRouter();

  const s = useSimpanOtomatis(draft);
  const fotoDraft = useFotoDraft(draft.kd_draft);
  const [memuatUlang, setMemuatUlang] = useState(false);
  const [membatalkan, setMembatalkan] = useState(false);

  const aktif = Math.min(Math.max(s.langkah, 1), LANGKAH_TERAKHIR);
  const terkunci = s.status === "bentrok" || s.status === "selesai";
  const keDaftar = urlHalaman(module, "karyawan");

  const ke = (no: number) => {
    if (no < 1 || no > LANGKAH_TERAKHIR || no === aktif) return;
    s.pindahLangkah(no);
    window.scrollTo({ top: 0 });
  };

  const muatUlang = async () => {
    setMemuatUlang(true);

    try {
      await s.muatUlang();
    } catch (error) {
      toast.error(getErrorMessage(error, "Draft gagal dimuat ulang"));
    } finally {
      setMemuatUlang(false);
    }
  };

  const batalkan = async () => {
    const konfirmasi = await Swal.fire({
      icon: "warning",
      title: "Batalkan penambahan karyawan?",
      text: "Semua isian di draft ini akan dibuang dan tidak bisa dikembalikan.",
      showCancelButton: true,
      confirmButtonText: "Ya, batalkan",
      cancelButtonText: "Lanjut mengisi",
      confirmButtonColor: "#dc2626",
    });

    if (!konfirmasi.isConfirmed) return;

    setMembatalkan(true);

    s.akhiri();

    try {
      await s.simpanSekarang();
      await buangDraftKaryawan(draft.kd_draft);

      toast.success("Penambahan karyawan dibatalkan");
      router.push(keDaftar);
    } catch (error) {
      toast.error(getErrorMessage(error, "Draft gagal dibuang"));

      try {
        await s.muatUlang();
      } catch {}

      setMembatalkan(false);
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div>
          <Link
            href={`${keDaftar}/draft`}
            className="mb-2 inline-flex items-center gap-1 text-sm text-gray-500 transition
              hover:text-gray-700"
          >
            <ArrowLeft size={14} />
            <span>Draft saya</span>
          </Link>
          <h1 className="text-2xl font-bold text-gray-800">Tambah Karyawan</h1>
          <p className="mt-1 text-sm text-gray-500">
            Langkah {aktif} dari {LANGKAH_TERAKHIR}: {LANGKAH[aktif - 1].label}
          </p>
        </div>

        <div className="text-sm">
          <Indikator status={s.status} jam={s.jamTersimpan} />
        </div>
      </div>

      {s.status === "bentrok" && (
        <div
          className="flex flex-col gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm
            text-red-800 md:flex-row md:items-center md:justify-between"
        >
          <div className="flex items-start gap-2">
            <AlertCircle size={18} className="mt-0.5 shrink-0" />
            <span>
              {s.pesanGalat ?? "Draft ini diubah dari tab atau perangkat lain."} Perubahan di
              halaman ini tidak disimpan. Muat ulang untuk melanjutkan dari versi terbaru.
            </span>
          </div>
          <button
            type="button"
            onClick={muatUlang}
            disabled={memuatUlang}
            className="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm
              font-medium text-white transition hover:bg-red-700 disabled:opacity-60"
          >
            <RefreshCcw size={14} className={memuatUlang ? "animate-spin" : ""} />
            <span>Muat ulang draft</span>
          </button>
        </div>
      )}

      {s.status === "gagal" && s.pesanGalat && (
        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
          {s.pesanGalat}. Isianmu masih ada di halaman ini; penyimpanan dicoba lagi otomatis.
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-[16rem_1fr]">
        <nav
          className="space-y-1 rounded-2xl border border-gray-200 bg-white p-2 shadow-sm
            lg:self-start"
        >
          {LANGKAH.map((l) => {
            const ini = l.no === aktif;
            const isi =
              l.kunci === "foto"
                ? fotoDraft.foto !== null
                : l.bagian.length > 0 && langkahTerisi(s.data, l.no);

            return (
              <button
                key={l.no}
                type="button"
                onClick={() => ke(l.no)}
                disabled={terkunci}
                className={`flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm
                transition disabled:cursor-not-allowed ${
                  ini ? "bg-blue-50 font-medium text-blue-700" : "text-gray-600 hover:bg-gray-100"
                }`}
              >
                <span
                  className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs
                  ${
                    isi
                      ? "bg-green-100 text-green-700"
                      : ini
                        ? "bg-blue-500 text-white"
                        : "bg-gray-100 text-gray-500"
                  }`}
                >
                  {isi ? <Check size={13} /> : l.no}
                </span>
                <span>{l.label}</span>
              </button>
            );
          })}
        </nav>

        <div className="space-y-6">
          <div
            className="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm"
            onInputCapture={kapitalkanKetikan}
          >
            {aktif === 1 && <LangkahFoto kd={draft.kd_draft} fotoDraft={fotoDraft} />}

            {aktif === 2 && <LangkahDataUmum data={s.data} ubahData={s.ubahData} />}

            {aktif === 3 && <LangkahProfilIdentitas data={s.data} ubahData={s.ubahData} />}

            {aktif === 4 && <LangkahAlamat data={s.data} ubahData={s.ubahData} />}

            {aktif === 5 && <LangkahKeluarga data={s.data} ubahData={s.ubahData} />}

            {aktif === 6 && <LangkahPendidikanPengalaman data={s.data} ubahData={s.ubahData} />}

            {aktif === 7 && <LangkahRekening data={s.data} ubahData={s.ubahData} />}

            {aktif === 8 && <LangkahKontrakPenempatan data={s.data} ubahData={s.ubahData} />}

            {aktif === LANGKAH_TERAKHIR && (
              <LangkahTinjau
                kd={draft.kd_draft}
                data={s.data}
                simpanSekarang={s.simpanSekarang}
                versi={s.versi}
                akhiri={s.akhiri}
                keLangkah={ke}
                selesai={() => router.push(keDaftar)}
              />
            )}
          </div>

          <div className="flex items-center justify-between">
            <div className="flex items-center gap-3">
              <button
                type="button"
                onClick={() => ke(aktif - 1)}
                disabled={aktif === 1 || terkunci || membatalkan}
                className="rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium
                  text-gray-700 transition hover:bg-gray-100 disabled:cursor-not-allowed
                  disabled:opacity-50"
              >
                Sebelumnya
              </button>

              <button
                type="button"
                onClick={batalkan}
                disabled={membatalkan || s.status === "selesai"}
                className="inline-flex items-center gap-2 rounded-xl border border-red-300 px-4 py-2
                  text-sm font-medium text-red-600 transition hover:bg-red-50
                  disabled:cursor-not-allowed disabled:opacity-50"
              >
                {membatalkan && <LoaderCircle size={14} className="animate-spin" />}
                <span>Batal</span>
              </button>
            </div>

            {aktif < LANGKAH_TERAKHIR && (
              <button
                type="button"
                onClick={() => ke(aktif + 1)}
                disabled={terkunci}
                className="rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white
                  transition hover:bg-blue-600 disabled:cursor-not-allowed disabled:opacity-50"
              >
                Berikutnya
              </button>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}

export default function KaryawanDraftWizard() {
  const { module, kd } = useParams<{ module: string; kd: string }>();

  const [draft, setDraft] = useState<DraftDetail | null>(null);
  const [galat, setGalat] = useState<string | null>(null);

  useEffect(() => {
    let batal = false;

    bukaDraftKaryawan(kd)
      .then((r) => {
        if (!batal) setDraft(r.data);
      })
      .catch((error) => {
        if (batal) return;

        setGalat(
          axios.isAxiosError(error) && error.response?.status === 404
            ? "Draft tidak ditemukan."
            : getErrorMessage(error, "Draft gagal dimuat"),
        );
      });

    return () => {
      batal = true;
    };
  }, [kd]);

  const kembali = (
    <Link
      href={urlHalaman(module, "karyawan", "draft")}
      className="mt-4 inline-block rounded-xl border border-gray-300 px-4 py-2 text-sm font-medium
        text-gray-700 transition hover:bg-gray-100"
    >
      Kembali ke Draft saya
    </Link>
  );

  if (galat) {
    return (
      <div className="rounded-2xl border border-red-200 bg-red-50 p-6 text-sm text-red-700">
        {galat}
        <div>{kembali}</div>
      </div>
    );
  }

  if (!draft) return <Pemuat />;

  if (draft.status !== "DRAFT") {
    const teks: Record<string, string> = {
      DISIMPAN: "Draft ini sudah disimpan menjadi karyawan.",
      DIBUANG: "Draft ini sudah dibuang.",
      KEDALUWARSA: "Draft ini sudah kedaluwarsa dan dihapus otomatis.",
    };

    return (
      <div className="rounded-2xl border border-gray-200 bg-white p-6 text-sm text-gray-700">
        {teks[draft.status] ?? "Draft ini tidak bisa diubah lagi."}
        <div>{kembali}</div>
      </div>
    );
  }

  return <Wizard key={draft.kd_draft} draft={draft} />;
}
