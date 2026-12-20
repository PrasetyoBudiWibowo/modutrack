"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import axios from "axios";
import {
  bukaDraftKaryawan,
  simpanDraftKaryawan,
  type DraftData,
  type DraftDetail,
} from "@/service/hrd/karyawanDraftService";
import { getErrorMessage } from "@/src/lib/errorMessage";

export type StatusSimpan =
  | "tersimpan" // semua perubahan sudah di server
  | "belum" // ada perubahan, menunggu jeda mengetik
  | "menyimpan"
  | "gagal" // gagal; jaringan/server akan dicoba lagi otomatis, galat isian menunggu perubahan berikutnya
  | "bentrok" // draft diubah dari tab/perangkat lain
  | "selesai"; // draft sudah disimpan menjadi karyawan; tidak ada penyimpanan lagi

const JEDA_KETIK_MS = 2000;
const JEDA_ULANG_MS = 5000;

/**
 * Simpan otomatis isian draft ke server.
 *
 * - Perubahan disimpan 2 detik setelah pengguna berhenti mengetik, dan segera saat pindah langkah.
 * - Penyimpanan berjalan satu per satu (berantai) sehingga versi draft selalu urut.
 * - Gagal karena jaringan/server dicoba lagi tiap 5 detik. Ditolak server (isian tidak valid) tidak diulang.
 * - Bentrok versi (HTTP 409) menghentikan penyimpanan dan meminta pengguna memuat ulang.
 */
export function useSimpanOtomatis(draft: DraftDetail) {
  const kd = draft.kd_draft;

  const [data, setDataState] = useState<DraftData>(draft.data ?? {});
  const [langkah, setLangkahState] = useState(draft.langkah_terakhir);
  const [status, setStatus] = useState<StatusSimpan>("tersimpan");
  const [jamTersimpan, setJamTersimpan] = useState<string>(
    draft.waktu_ubah.slice(0, 5),
  );
  const [pesanGalat, setPesanGalat] = useState<string | null>(null);

  // Nilai terbaru untuk dibaca dari callback yang berjalan tertunda
  const dataRef = useRef<DraftData>(draft.data ?? {});
  const langkahRef = useRef(draft.langkah_terakhir);
  const versiRef = useRef(draft.versi);

  const kotor = useRef(false);
  const antrian = useRef<Promise<boolean>>(Promise.resolve(true));
  const sedangSimpan = useRef(false);
  const berhenti = useRef<"bentrok" | "selesai" | null>(null);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const ulangRef = useRef<() => void>(() => {});

  const hapusTimer = () => {
    if (timer.current) {
      clearTimeout(timer.current);
      timer.current = null;
    }
  };

  const kerjakan = useCallback(async (): Promise<boolean> => {
    if (berhenti.current) return berhenti.current === "selesai";
    if (!kotor.current) return true;

    sedangSimpan.current = true;
    setStatus("menyimpan");
    kotor.current = false;

    try {
      const r = await simpanDraftKaryawan(kd, {
        data: dataRef.current,
        versi: versiRef.current,
        langkah: langkahRef.current,
      });

      versiRef.current = r.data.versi;
      setJamTersimpan(r.data.waktu_ubah.slice(0, 5));
      setPesanGalat(null);
      setStatus(kotor.current ? "belum" : "tersimpan");

      return true;
    } catch (error) {
      kotor.current = true; // perubahan ini belum sampai ke server

      if (axios.isAxiosError(error) && error.response?.status === 409) {
        berhenti.current = "bentrok";
        setStatus("bentrok");
        setPesanGalat(getErrorMessage(error));
        return false;
      }

      setStatus("gagal");
      setPesanGalat(getErrorMessage(error, "Draft belum tersimpan"));

      const ditolakServer =
        axios.isAxiosError(error) &&
        error.response !== undefined &&
        error.response.status < 500 &&
        error.response.status !== 408 &&
        error.response.status !== 429;

      // Jaringan atau server bermasalah: coba lagi sendiri. Ditolak (isian tidak valid): tunggu pengguna mengubah isian.
      if (!ditolakServer) {
        hapusTimer();
        timer.current = setTimeout(() => ulangRef.current(), JEDA_ULANG_MS);
      }

      return false;
    } finally {
      sedangSimpan.current = false;
    }
  }, [kd]);

  /** Menyimpan sekarang (menunggu penyimpanan yang sedang berjalan). true bila semua perubahan sudah di server. */
  const simpanSekarang = useCallback((): Promise<boolean> => {
    hapusTimer();
    antrian.current = antrian.current.then(kerjakan);
    return antrian.current;
  }, [kerjakan]);

  useEffect(() => {
    ulangRef.current = () => void simpanSekarang();
  }, [simpanSekarang]);

  const tandaiKotor = useCallback(() => {
    if (berhenti.current) return;

    kotor.current = true;
    setStatus((s) => (s === "menyimpan" ? s : "belum"));

    hapusTimer();
    timer.current = setTimeout(() => void simpanSekarang(), JEDA_KETIK_MS);
  }, [simpanSekarang]);

  const ubahData = useCallback(
    (ubah: (lama: DraftData) => DraftData) => {
      const baru = ubah(dataRef.current);
      dataRef.current = baru;
      setDataState(baru);
      tandaiKotor();
    },
    [tandaiKotor],
  );

  const pindahLangkah = useCallback(
    (no: number) => {
      langkahRef.current = no;
      setLangkahState(no);
      tandaiKotor();
      void simpanSekarang();
    },
    [tandaiKotor, simpanSekarang],
  );

  /** Mengambil ulang draft dari server, membuang perubahan yang belum tersimpan di tab ini. */
  const muatUlang = useCallback(async () => {
    hapusTimer();

    const r = await bukaDraftKaryawan(kd);
    const baru = r.data;

    dataRef.current = baru.data ?? {};
    langkahRef.current = baru.langkah_terakhir;
    versiRef.current = baru.versi;

    kotor.current = false;
    berhenti.current = baru.status === "DRAFT" ? null : "selesai";

    setDataState(dataRef.current);
    setLangkahState(baru.langkah_terakhir);
    setJamTersimpan(baru.waktu_ubah.slice(0, 5));
    setPesanGalat(null);
    setStatus(baru.status === "DRAFT" ? "tersimpan" : "selesai");
  }, [kd]);

  /** Dipanggil setelah draft berhasil dijadikan karyawan: tidak ada lagi yang perlu disimpan. */
  const akhiri = useCallback(() => {
    hapusTimer();
    kotor.current = false;
    berhenti.current = "selesai";
    setStatus("selesai");
  }, []);

  // Peringatan sebelum menutup tab bila masih ada yang belum tersimpan; simpan saat tab disembunyikan.
  useEffect(() => {
    const sebelumTutup = (e: BeforeUnloadEvent) => {
      if (kotor.current || sedangSimpan.current) {
        e.preventDefault();
        e.returnValue = "";
      }
    };

    const saatTersembunyi = () => {
      if (document.visibilityState === "hidden") void simpanSekarang();
    };

    window.addEventListener("beforeunload", sebelumTutup);
    document.addEventListener("visibilitychange", saatTersembunyi);

    return () => {
      window.removeEventListener("beforeunload", sebelumTutup);
      document.removeEventListener("visibilitychange", saatTersembunyi);

      // pindah halaman di dalam aplikasi: kirim yang tersisa (permintaan tetap berjalan walau komponen dilepas)
      void simpanSekarang();
    };
  }, [simpanSekarang]);

  return {
    data,
    ubahData,
    langkah,
    pindahLangkah,
    status,
    jamTersimpan,
    pesanGalat,
    simpanSekarang,
    muatUlang,
    akhiri,
    versi: () => versiRef.current,
  };
}
