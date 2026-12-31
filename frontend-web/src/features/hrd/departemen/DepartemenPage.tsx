"use client";

import { ReactNode, useCallback, useEffect, useMemo, useState } from "react";
import {
  ArrowRightLeft,
  ChevronDown,
  ChevronRight,
  FileSpreadsheet,
  FileText,
  History,
  Layers,
  LoaderCircle,
  Pencil,
  Plus,
  Power,
  PowerOff,
  Users,
} from "lucide-react";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";
import HelpPanel from "@/src/components/ui/common/HelpPanel";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import ModalCreateDepartemen from "@/src/components/ui/hrd/departemen/ModalCreateDepartemen";
import ModalEditDepartemen from "@/src/components/ui/hrd/departemen/ModalEditDepartemen";
import ModalIndukDepartemen from "@/src/components/ui/hrd/departemen/ModalIndukDepartemen";
import ModalDivisiDepartemen from "@/src/components/ui/hrd/departemen/ModalDivisiDepartemen";
import ModalStatusDepartemen from "@/src/components/ui/hrd/departemen/ModalStatusDepartemen";
import ModalRiwayatDepartemen from "@/src/components/ui/hrd/departemen/ModalRiwayatDepartemen";
import ModalExportDepartemen from "@/src/components/ui/hrd/departemen/ModalExportDepartemen";
import {
  getAllDepartemen,
  getOpsiDivisi,
  getOpsiPerusahaan,
  type Departemen,
  type OpsiDivisi,
  type OpsiPerusahaan,
} from "@/service/hrd/departemenService";

const TANPA_DIVISI = "__TANPA__";

type BuatState = {
  induk: Departemen | null;
  kdPerusahaan: string;
  kdDivisi: string;
};

export default function DepartemenPage() {
  const izin = useIzinHalaman();
  const [items, setItems] = useState<Departemen[]>([]);
  const [perusahaan, setPerusahaan] = useState<OpsiPerusahaan[]>([]);
  const [divisi, setDivisi] = useState<OpsiDivisi[]>([]);
  const [loading, setLoading] = useState(true);
  const [filterPerusahaan, setFilterPerusahaan] = useState("");
  const [filterDivisi, setFilterDivisi] = useState("");
  const [tampilNonaktif, setTampilNonaktif] = useState(true);
  const [tertutup, setTertutup] = useState<Set<string>>(new Set());

  const [buat, setBuat] = useState<BuatState | null>(null);
  const [ubah, setUbah] = useState<Departemen | null>(null);
  const [pindahInduk, setPindahInduk] = useState<Departemen | null>(null);
  const [pindahDivisi, setPindahDivisi] = useState<Departemen | null>(null);
  const [status, setStatus] = useState<{
    item: Departemen;
    aktif: boolean;
  } | null>(null);
  const [riwayat, setRiwayat] = useState<Departemen | null>(null);
  const [exportJenis, setExportJenis] = useState<"excel" | "pdf" | null>(null);

  const load = useCallback(async () => {
    try {
      const [departemenRes, perusahaanRes, divisiRes] = await Promise.all([
        getAllDepartemen(),
        getOpsiPerusahaan(),
        getOpsiDivisi(),
      ]);
      setItems(departemenRes.data ?? []);
      setPerusahaan(perusahaanRes.data ?? []);
      setDivisi(divisiRes.data ?? []);
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const opsiFilterDivisi = useMemo(() => {
    const daftar = divisi
      .filter((d) => !filterPerusahaan || d.kd_perusahaan === filterPerusahaan)
      .sort((a, b) => a.nama_divisi.localeCompare(b.nama_divisi))
      .map((d) => ({
        value: d.kd_divisi,
        label: `${d.nama_divisi} [${d.kode}]`,
      }));

    return [{ value: TANPA_DIVISI, label: "(Tanpa divisi)" }, ...daftar];
  }, [divisi, filterPerusahaan]);

  const tampil = useMemo(
    () =>
      items.filter((d) => {
        if (!tampilNonaktif && d.status !== "AKTIF") return false;
        if (filterPerusahaan && d.kd_perusahaan !== filterPerusahaan) return false;
        if (filterDivisi === TANPA_DIVISI) return d.kd_divisi === null;
        if (filterDivisi) return d.kd_divisi === filterDivisi;
        return true;
      }),
    [items, tampilNonaktif, filterPerusahaan, filterDivisi],
  );

  const anak = useMemo(() => {
    const map = new Map<string | null, Departemen[]>();

    for (const d of tampil) {
      map.set(d.kd_induk, [...(map.get(d.kd_induk) ?? []), d]);
    }

    map.forEach((list) => list.sort((a, b) => a.nama_departemen.localeCompare(b.nama_departemen)));

    return map;
  }, [tampil]);

  const grup = useMemo(
    () =>
      perusahaan
        .filter((p) => !filterPerusahaan || p.kd_perusahaan === filterPerusahaan)
        .map((p) => {
          const akar = tampil.filter(
            (d) => d.kd_perusahaan === p.kd_perusahaan && d.kd_induk === null,
          );

          const kelompokDivisi = divisi
            .filter((v) => v.kd_perusahaan === p.kd_perusahaan)
            .sort((a, b) => a.nama_divisi.localeCompare(b.nama_divisi))
            .map((v) => ({
              divisi: v as OpsiDivisi | null,
              akar: akar.filter((d) => d.kd_divisi === v.kd_divisi),
            }))
            .filter((k) => k.akar.length > 0);

          const tanpaDivisi = akar.filter((d) => d.kd_divisi === null);

          const kelompok = [
            ...kelompokDivisi,
            ...(tanpaDivisi.length > 0
              ? [{ divisi: null as OpsiDivisi | null, akar: tanpaDivisi }]
              : []),
          ];

          return { perusahaan: p, kelompok };
        })
        .filter((g) => g.kelompok.length > 0),
    [perusahaan, divisi, tampil, filterPerusahaan],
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

  const renderNodes = (list: Departemen[], level: number): ReactNode =>
    list.map((d) => {
      const kids = anak.get(d.kd_departemen) ?? [];
      const terbuka = !tertutup.has(d.kd_departemen);
      const aktif = d.status === "AKTIF";

      return (
        <div key={d.kd_departemen}>
          <div
            className={`flex flex-wrap items-center gap-3 border-b border-gray-100 py-3 pr-4
              transition hover:bg-yellow-200 ${aktif ? "" : "bg-gray-50/70"}`}
            style={{ paddingLeft: 16 + level * 28 }}
          >
            {kids.length > 0 ? (
              <button
                onClick={() => toggleBuka(d.kd_departemen)}
                className="rounded p-0.5 text-gray-500 transition hover:bg-gray-200"
              >
                {terbuka ? <ChevronDown size={16} /> : <ChevronRight size={16} />}
              </button>
            ) : (
              <span className="w-5" />
            )}

            <Users size={18} className={aktif ? "text-blue-500" : "text-gray-400"} />

            <div className="min-w-[200px] flex-1">
              <div className="flex flex-wrap items-center gap-2">
                <span className={`font-medium ${aktif ? "text-gray-800" : "text-gray-400"}`}>
                  {d.nama_departemen}
                </span>
                <span className="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-600">
                  {d.kode}
                </span>
                {!aktif && (
                  <span
                    className="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700"
                  >
                    Nonaktif
                  </span>
                )}
              </div>

              {d.keterangan && <p className="mt-0.5 text-xs text-gray-500">{d.keterangan}</p>}
            </div>

            <div className="flex items-center gap-1">
              {aktif && izin.insert && (
                <button
                  onClick={() =>
                    setBuat({
                      induk: d,
                      kdPerusahaan: d.kd_perusahaan,
                      kdDivisi: d.kd_divisi ?? "",
                    })
                  }
                  title="Tambah sub-departemen"
                  className={`${iconBtn} text-green-600 hover:bg-green-50`}
                >
                  <Plus size={18} />
                </button>
              )}

              {izin.edit && (
                <button
                  onClick={() => setUbah(d)}
                  title="Ubah"
                  className={`${iconBtn} text-blue-500 hover:bg-blue-50`}
                >
                  <Pencil size={16} />
                </button>
              )}

              {aktif && izin.edit && (
                <button
                  onClick={() => setPindahInduk(d)}
                  title="Pindahkan ke induk lain"
                  className={`${iconBtn} text-gray-500 hover:bg-gray-100`}
                >
                  <ArrowRightLeft size={16} />
                </button>
              )}

              {aktif && izin.edit && d.kd_induk === null && (
                <button
                  onClick={() => setPindahDivisi(d)}
                  title="Pindahkan ke divisi lain"
                  className={`${iconBtn} text-gray-500 hover:bg-gray-100`}
                >
                  <Layers size={16} />
                </button>
              )}

              {izin.hapus && (
                <button
                  onClick={() => setStatus({ item: d, aktif: !aktif })}
                  title={aktif ? "Nonaktifkan" : "Aktifkan kembali"}
                  className={`${iconBtn}
                  ${aktif ? "text-red-500 hover:bg-red-50" : "text-green-600 hover:bg-green-50"}`}
                >
                  {aktif ? <PowerOff size={16} /> : <Power size={16} />}
                </button>
              )}

              <button
                onClick={() => setRiwayat(d)}
                title="Riwayat"
                className={`${iconBtn} text-gray-500 hover:bg-gray-100`}
              >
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
        <ModalCreateDepartemen
          key={buat.induk?.kd_departemen ?? "akar"}
          induk={buat.induk}
          kdPerusahaan={buat.kdPerusahaan}
          kdDivisi={buat.kdDivisi}
          perusahaanOptions={perusahaan}
          divisiOptions={divisi}
          semua={items}
          onClose={() => setBuat(null)}
          onSuccess={load}
        />
      )}
      {ubah && (
        <ModalEditDepartemen
          key={ubah.kd_departemen}
          item={ubah}
          onClose={() => setUbah(null)}
          onSuccess={load}
        />
      )}
      {pindahInduk && (
        <ModalIndukDepartemen
          key={pindahInduk.kd_departemen}
          item={pindahInduk}
          semua={items}
          onClose={() => setPindahInduk(null)}
          onSuccess={load}
        />
      )}
      {pindahDivisi && (
        <ModalDivisiDepartemen
          key={pindahDivisi.kd_departemen}
          item={pindahDivisi}
          divisiOptions={divisi}
          onClose={() => setPindahDivisi(null)}
          onSuccess={load}
        />
      )}
      {status && (
        <ModalStatusDepartemen
          key={status.item.kd_departemen}
          item={status.item}
          aktif={status.aktif}
          subAktif={jumlahSubAktif(status.item.kd_departemen)}
          onClose={() => setStatus(null)}
          onSuccess={load}
        />
      )}
      {riwayat && (
        <ModalRiwayatDepartemen
          key={riwayat.kd_departemen}
          item={riwayat}
          onClose={() => setRiwayat(null)}
        />
      )}
      {exportJenis && (
        <ModalExportDepartemen
          jenis={exportJenis}
          kdPerusahaan={filterPerusahaan}
          kdDivisi={filterDivisi}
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

  const tampilSubheader = (p: OpsiPerusahaan) =>
    divisi.some((v) => v.kd_perusahaan === p.kd_perusahaan);

  return (
    <div className="space-y-6">
      {modal}

      <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Departemen</h1>
          <p className="mt-1 text-sm text-gray-500">
            {items.length} departemen, {items.filter((d) => d.status === "AKTIF").length} aktif
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-4">
          <div className="w-72">
            <SearchSelect
              id="filter-perusahaan-departemen"
              options={perusahaan.map((p) => ({
                value: p.kd_perusahaan,
                label: `${p.nama} [${p.kode_cabang}]`,
              }))}
              value={filterPerusahaan}
              onChange={(v) => {
                setFilterPerusahaan(v);
                setFilterDivisi("");
              }}
              placeholder="Semua perusahaan"
            />
          </div>

          <div className="w-64">
            <SearchSelect
              id="filter-divisi-departemen"
              options={opsiFilterDivisi}
              value={filterDivisi}
              onChange={setFilterDivisi}
              placeholder="Semua divisi"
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

          {izin.export && (
            <>
              <button
                onClick={() => setExportJenis("excel")}
                className="inline-flex items-center gap-2 rounded-xl border border-green-600 px-4
                  py-2 text-sm font-medium text-green-700 transition hover:bg-green-50"
              >
                <FileSpreadsheet size={16} className="text-green-600" />
                Excel
              </button>

              <button
                onClick={() => setExportJenis("pdf")}
                className="inline-flex items-center gap-2 rounded-xl border border-red-500 px-4 py-2
                  text-sm font-medium text-red-600 transition hover:bg-red-50"
              >
                <FileText size={16} className="text-red-500" />
                PDF
              </button>
            </>
          )}

          {izin.insert && perusahaan.length > 0 && (
            <button
              onClick={() =>
                setBuat({
                  induk: null,
                  kdPerusahaan: filterPerusahaan,
                  kdDivisi: filterDivisi && filterDivisi !== TANPA_DIVISI ? filterDivisi : "",
                })
              }
              className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
                font-medium text-white transition hover:bg-blue-600"
            >
              <Plus size={18} />
              <span>Tambah Departemen</span>
            </button>
          )}
        </div>
      </div>

      {perusahaan.length === 0 ? (
        <div
          className="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm
            text-gray-600 shadow-sm"
        >
          Belum ada perusahaan yang dapat Anda kelola. Departemen dibuat di dalam perusahaan, jadi
          buat perusahaan terlebih dahulu di menu Perusahaan &amp; Cabang, atau hubungi admin jika
          Anda belum ditempatkan di perusahaan mana pun.
        </div>
      ) : grup.length === 0 ? (
        <div
          className="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm
            text-gray-600 shadow-sm"
        >
          Belum ada departemen. Klik <b>Tambah Departemen</b> untuk membuat departemen pertama.
        </div>
      ) : (
        grup.map((g) => (
          <div
            key={g.perusahaan.kd_perusahaan}
            className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
          >
            <div
              className="border-b border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-semibold
                text-gray-700"
            >
              {g.perusahaan.nama}{" "}
              <span
                className="ml-1 rounded bg-gray-200 px-1.5 py-0.5 font-mono text-xs font-normal
                  text-gray-600"
              >
                {g.perusahaan.kode_cabang}
              </span>
            </div>

            {g.kelompok.map((k) => (
              <div key={k.divisi?.kd_divisi ?? "tanpa-divisi"}>
                {tampilSubheader(g.perusahaan) && (
                  <div
                    className="flex items-center justify-between gap-3 border-b border-gray-100
                      bg-blue-50/50 px-4 py-2 transition hover:bg-yellow-200"
                  >
                    <span className="text-sm font-medium text-gray-700">
                      {k.divisi ? (
                        <>
                          {k.divisi.nama_divisi}{" "}
                          <span
                            className="ml-1 rounded bg-white px-1.5 py-0.5 font-mono text-xs
                              font-normal text-gray-600"
                          >
                            {k.divisi.kode}
                          </span>
                        </>
                      ) : (
                        <span className="text-gray-500 italic">Tanpa divisi</span>
                      )}
                    </span>

                    {izin.insert && (
                      <button
                        onClick={() =>
                          setBuat({
                            induk: null,
                            kdPerusahaan: g.perusahaan.kd_perusahaan,
                            kdDivisi: k.divisi?.kd_divisi ?? "",
                          })
                        }
                        title="Tambah departemen di sini"
                        className={`${iconBtn} text-green-600 hover:bg-green-50`}
                      >
                        <Plus size={18} />
                      </button>
                    )}
                  </div>
                )}

                {renderNodes(k.akar, 0)}
              </div>
            ))}
          </div>
        ))
      )}

      <HelpPanel title="Keterangan tombol">
        <ul className="space-y-1">
          <li>
            <Plus size={14} className="mr-1 inline text-green-600" />
            Tambah sub-departemen di bawah departemen tersebut
          </li>
          <li>
            <Pencil size={14} className="mr-1 inline text-blue-500" />
            Ubah kode, nama, atau keterangan
          </li>
          <li>
            <ArrowRightLeft size={14} className="mr-1 inline text-gray-500" />
            Pindahkan ke induk lain (divisi mengikuti induk baru)
          </li>
          <li>
            <Layers size={14} className="mr-1 inline text-gray-500" />
            Pindahkan ke divisi lain (hanya departemen tingkat atas)
          </li>
          <li>
            <PowerOff size={14} className="mr-1 inline text-red-500" />
            Nonaktifkan (data tidak dihapus; sub-departemen aktif harus diselesaikan dulu)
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
