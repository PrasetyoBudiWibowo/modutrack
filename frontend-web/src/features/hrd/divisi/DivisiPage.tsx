"use client";

import { ReactNode, useCallback, useEffect, useMemo, useState } from "react";
import {
  ArrowRightLeft,
  ChevronDown,
  ChevronRight,
  FileSpreadsheet,
  FileText,
  History,
  LoaderCircle,
  Network,
  Pencil,
  Plus,
  Power,
  PowerOff,
} from "lucide-react";
import HelpPanel from "@/src/components/ui/common/HelpPanel";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import ModalCreateDivisi from "@/src/components/ui/hrd/divisi/ModalCreateDivisi";
import ModalEditDivisi from "@/src/components/ui/hrd/divisi/ModalEditDivisi";
import ModalIndukDivisi from "@/src/components/ui/hrd/divisi/ModalIndukDivisi";
import ModalStatusDivisi from "@/src/components/ui/hrd/divisi/ModalStatusDivisi";
import ModalRiwayatDivisi from "@/src/components/ui/hrd/divisi/ModalRiwayatDivisi";
import ModalExportDivisi from "@/src/components/ui/hrd/divisi/ModalExportDivisi";
import {
  getAllDivisi,
  getOpsiPerusahaan,
  type Divisi,
  type OpsiPerusahaan,
} from "@/service/hrd/divisiService";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";

export default function DivisiPage() {
  const izin = useIzinHalaman();
  const [items, setItems] = useState<Divisi[]>([]);
  const [perusahaan, setPerusahaan] = useState<OpsiPerusahaan[]>([]);
  const [loading, setLoading] = useState(true);
  const [filterPerusahaan, setFilterPerusahaan] = useState("");
  const [tampilNonaktif, setTampilNonaktif] = useState(true);
  const [tertutup, setTertutup] = useState<Set<string>>(new Set());

  const [buat, setBuat] = useState<{ induk: Divisi | null } | null>(null);
  const [ubah, setUbah] = useState<Divisi | null>(null);
  const [pindah, setPindah] = useState<Divisi | null>(null);
  const [status, setStatus] = useState<{
    item: Divisi;
    aktif: boolean;
  } | null>(null);
  const [riwayat, setRiwayat] = useState<Divisi | null>(null);
  const [exportJenis, setExportJenis] = useState<"excel" | "pdf" | null>(null);

  const load = useCallback(async () => {
    try {
      const [divisiRes, perusahaanRes] = await Promise.all([
        getAllDivisi(),
        getOpsiPerusahaan(),
      ]);
      setItems(divisiRes.data ?? []);
      setPerusahaan(perusahaanRes.data ?? []);
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const tampil = useMemo(
    () =>
      items.filter(
        (d) =>
          (tampilNonaktif || d.status === "AKTIF") &&
          (!filterPerusahaan || d.kd_perusahaan === filterPerusahaan),
      ),
    [items, tampilNonaktif, filterPerusahaan],
  );

  const anak = useMemo(() => {
    const map = new Map<string | null, Divisi[]>();

    for (const d of tampil) {
      map.set(d.kd_induk, [...(map.get(d.kd_induk) ?? []), d]);
    }

    map.forEach((list) =>
      list.sort((a, b) => a.nama_divisi.localeCompare(b.nama_divisi)),
    );

    return map;
  }, [tampil]);

  const grup = useMemo(
    () =>
      perusahaan
        .filter(
          (p) => !filterPerusahaan || p.kd_perusahaan === filterPerusahaan,
        )
        .map((p) => ({
          perusahaan: p,
          akar: tampil.filter(
            (d) => d.kd_perusahaan === p.kd_perusahaan && d.kd_induk === null,
          ),
        }))
        .filter((g) => g.akar.length > 0),
    [perusahaan, tampil, filterPerusahaan],
  );

  const jumlahSubAktif = (kd: string) =>
    items.filter((d) => d.kd_induk === kd && d.status === "AKTIF").length;

  const toggleBuka = (kd: string) =>
    setTertutup((prev) => {
      const next = new Set(prev);
      if (next.has(kd)) next.delete(kd);
      else next.add(kd);
      return next;
    });

  const iconBtn = "rounded-lg p-1.5 transition";

  const renderNodes = (list: Divisi[], level: number): ReactNode =>
    list.map((d) => {
      const kids = anak.get(d.kd_divisi) ?? [];
      const terbuka = !tertutup.has(d.kd_divisi);
      const aktif = d.status === "AKTIF";

      return (
        <div key={d.kd_divisi}>
          <div
            className={`flex flex-wrap items-center gap-3 border-b border-gray-100 py-3 pr-4 transition hover:bg-yellow-300 ${
              aktif ? "" : "bg-gray-50/70"
            }`}
            style={{ paddingLeft: 16 + level * 28 }}>
            {kids.length > 0 ? (
              <button
                onClick={() => toggleBuka(d.kd_divisi)}
                className="rounded p-0.5 text-gray-500 transition hover:bg-gray-200">
                {terbuka ? (
                  <ChevronDown size={16} />
                ) : (
                  <ChevronRight size={16} />
                )}
              </button>
            ) : (
              <span className="w-5" />
            )}

            <Network
              size={18}
              className={aktif ? "text-blue-500" : "text-gray-400"}
            />

            <div className="min-w-[200px] flex-1">
              <div className="flex flex-wrap items-center gap-2">
                <span
                  className={`font-medium ${aktif ? "text-gray-800" : "text-gray-400"}`}>
                  {d.nama_divisi}
                </span>
                <span className="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-600">
                  {d.kode}
                </span>
                {!aktif && (
                  <span className="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">
                    Nonaktif
                  </span>
                )}
              </div>

              {d.keterangan && (
                <p className="mt-0.5 text-xs text-gray-500">{d.keterangan}</p>
              )}
            </div>

            <div className="flex items-center gap-1">
              {aktif && izin.insert && (
                <button
                  onClick={() => setBuat({ induk: d })}
                  title="Tambah sub-divisi"
                  className={`${iconBtn} text-green-600 hover:bg-green-50`}>
                  <Plus size={18} />
                </button>
              )}

              {izin.edit && (
                <button
                  onClick={() => setUbah(d)}
                  title="Ubah"
                  className={`${iconBtn} text-blue-500 hover:bg-blue-50`}>
                  <Pencil size={16} />
                </button>
              )}

              {aktif && izin.edit && (
                <button
                  onClick={() => setPindah(d)}
                  title="Pindahkan"
                  className={`${iconBtn} text-gray-500 hover:bg-gray-100`}>
                  <ArrowRightLeft size={16} />
                </button>
              )}

              {izin.hapus && (
                <button
                  onClick={() => setStatus({ item: d, aktif: !aktif })}
                  title={aktif ? "Nonaktifkan" : "Aktifkan kembali"}
                  className={`${iconBtn} ${aktif ? "text-red-500 hover:bg-red-50" : "text-green-600 hover:bg-green-50"}`}>
                  {aktif ? <PowerOff size={16} /> : <Power size={16} />}
                </button>
              )}

              <button
                onClick={() => setRiwayat(d)}
                title="Riwayat"
                className={`${iconBtn} text-gray-500 hover:bg-gray-100`}>
                <History size={16} />
              </button>
            </div>
          </div>

          {kids.length > 0 && terbuka && renderNodes(kids, level + 1)}
        </div>
      );
    });

  const modal = (
    <>
      {buat && (
        <ModalCreateDivisi
          key={buat.induk?.kd_divisi ?? "akar"}
          induk={buat.induk}
          kdPerusahaan={filterPerusahaan}
          perusahaanOptions={perusahaan}
          semua={items}
          onClose={() => setBuat(null)}
          onSuccess={load}
        />
      )}
      {ubah && (
        <ModalEditDivisi
          key={ubah.kd_divisi}
          item={ubah}
          onClose={() => setUbah(null)}
          onSuccess={load}
        />
      )}
      {pindah && (
        <ModalIndukDivisi
          key={pindah.kd_divisi}
          item={pindah}
          semua={items}
          onClose={() => setPindah(null)}
          onSuccess={load}
        />
      )}
      {status && (
        <ModalStatusDivisi
          key={status.item.kd_divisi}
          item={status.item}
          aktif={status.aktif}
          subAktif={jumlahSubAktif(status.item.kd_divisi)}
          onClose={() => setStatus(null)}
          onSuccess={load}
        />
      )}
      {riwayat && (
        <ModalRiwayatDivisi
          key={riwayat.kd_divisi}
          item={riwayat}
          onClose={() => setRiwayat(null)}
        />
      )}
      {exportJenis && (
        <ModalExportDivisi
          key={exportJenis}
          jenis={exportJenis}
          kdPerusahaan={filterPerusahaan}
          tampilNonaktif={tampilNonaktif}
          onClose={() => setExportJenis(null)}
        />
      )}
    </>
  );

  if (loading) {
    return (
      <div className="flex items-center justify-center gap-2 py-24 text-gray-500">
        <LoaderCircle size={20} className="animate-spin" />
        <span>Memuat data...</span>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {modal}

      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Divisi</h1>
          <p className="mt-1 text-sm text-gray-500">
            {items.length} divisi,{" "}
            {items.filter((d) => d.status === "AKTIF").length} aktif
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <div className="w-72">
            <SearchSelect
              id="filter-perusahaan-divisi"
              options={perusahaan.map((p) => ({
                value: p.kd_perusahaan,
                label: `${p.nama} [${p.kode_cabang}]`,
              }))}
              value={filterPerusahaan}
              onChange={setFilterPerusahaan}
              placeholder="Semua perusahaan"
            />
          </div>

          <label className="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-600">
            <input
              type="checkbox"
              checked={tampilNonaktif}
              onChange={(e) => setTampilNonaktif(e.target.checked)}
              className="h-4 w-4"
            />
            Tampilkan yang nonaktif
          </label>

          {perusahaan.length > 0 && (
            <>
              {izin.export && (
                <>
                  <button
                    onClick={() => setExportJenis("excel")}
                    className="inline-flex items-center gap-2 rounded-xl border border-green-600 px-4 py-2 text-sm font-medium text-green-700 transition hover:bg-green-50">
                    <FileSpreadsheet size={16} className="text-green-600" />
                    <span>Excel</span>
                  </button>

                  <button
                    onClick={() => setExportJenis("pdf")}
                    className="inline-flex items-center gap-2 rounded-xl border border-red-500 px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                    <FileText size={16} className="text-red-500" />
                    <span>PDF</span>
                  </button>
                </>
              )}

              {izin.insert && (
                <button
                  onClick={() => setBuat({ induk: null })}
                  className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600">
                  <Plus size={18} />
                  <span>Tambah Divisi</span>
                </button>
              )}
            </>
          )}
        </div>
      </div>

      {perusahaan.length === 0 ? (
        <div className="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-600 shadow-sm">
          Belum ada perusahaan yang dapat Anda kelola. Divisi dibuat di dalam
          perusahaan, jadi buat perusahaan terlebih dahulu di menu Perusahaan
          &amp; Cabang, atau hubungi admin jika Anda belum ditempatkan di
          perusahaan mana pun.
        </div>
      ) : grup.length === 0 ? (
        <div className="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-600 shadow-sm">
          Belum ada divisi. Klik <b>Tambah Divisi</b> untuk membuat divisi
          pertama.
        </div>
      ) : (
        grup.map((g) => (
          <div
            key={g.perusahaan.kd_perusahaan}
            className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div className="border-b border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold text-gray-700">
              {g.perusahaan.nama}{" "}
              <span className="ml-1 rounded bg-gray-200 px-1.5 py-0.5 font-mono text-xs font-normal text-gray-600">
                {g.perusahaan.kode_cabang}
              </span>
            </div>
            {renderNodes(g.akar, 0)}
          </div>
        ))
      )}

      <HelpPanel title="Keterangan tombol">
        <ul className="space-y-1">
          <li>
            <Plus size={14} className="mr-1 inline text-green-600" />
            Tambah sub-divisi di bawah divisi tersebut
          </li>
          <li>
            <Pencil size={14} className="mr-1 inline text-blue-500" />
            Ubah kode, nama, atau keterangan
          </li>
          <li>
            <ArrowRightLeft size={14} className="mr-1 inline text-gray-500" />
            Pindahkan ke induk lain dalam perusahaan yang sama
          </li>
          <li>
            <PowerOff size={14} className="mr-1 inline text-red-500" />
            Nonaktifkan (data tidak dihapus)
          </li>
          <li>
            <History size={14} className="mr-1 inline text-gray-500" />
            Lihat riwayat perubahan
          </li>
        </ul>
      </HelpPanel>
    </div>
  );
}
