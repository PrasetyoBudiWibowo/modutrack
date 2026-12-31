"use client";

import { urlHalaman } from "@/src/lib/rute";
import { ReactNode, useCallback, useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import {
  ArrowRightLeft,
  Briefcase,
  ChevronDown,
  ChevronRight,
  History,
  ListTree,
  LoaderCircle,
  Pencil,
  Plus,
  Power,
  PowerOff,
  Table2,
  FileSpreadsheet,
  FileText,
} from "lucide-react";
import Toolbar from "@/src/components/data-table/toolbar";
import { DataTable } from "@/src/components/data-table/data-table";
import { jabatanColumns } from "@/src/components/data-table/columns/hrd/jabatanColumns";
import HelpPanel from "@/src/components/ui/common/HelpPanel";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import ModalCreateJabatan from "@/src/components/ui/hrd/jabatan/ModalCreateJabatan";
import ModalEditJabatan from "@/src/components/ui/hrd/jabatan/ModalEditJabatan";
import ModalIndukJabatan from "@/src/components/ui/hrd/jabatan/ModalIndukJabatan";
import ModalStrukturJabatan from "@/src/components/ui/hrd/jabatan/ModalStrukturJabatan";
import ModalStatusJabatan from "@/src/components/ui/hrd/jabatan/ModalStatusJabatan";
import ModalRiwayatJabatan from "@/src/components/ui/hrd/jabatan/ModalRiwayatJabatan";
import ModalExportJabatanExcel from "@/src/components/ui/hrd/jabatan/export/ModalExportJabatanExcel";
import ModalExportJabatanPdf from "@/src/components/ui/hrd/jabatan/export/ModalExportJabatanPdf";
import { useMyModuleStore } from "@/src/store/akses/myModuleSlice";
import {
  getAllJabatan,
  getOpsiLevelJabatan,
  getOpsiPerusahaanJabatan,
  type Jabatan,
  type OpsiLevel,
  type OpsiPerusahaan,
} from "@/service/hrd/jabatanService";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";

type Tampilan = "tabel" | "pohon";

const KUNCI_TAMPILAN = "modutrack.jabatan.tampilan";

export default function JabatanPage() {
  const { module: slug } = useParams<{ module: string }>();

  const [items, setItems] = useState<Jabatan[]>([]);
  const [perusahaan, setPerusahaan] = useState<OpsiPerusahaan[]>([]);
  const [levels, setLevels] = useState<OpsiLevel[]>([]);
  const [loading, setLoading] = useState(true);
  const [filterPerusahaan, setFilterPerusahaan] = useState("");
  const [filterLevel, setFilterLevel] = useState("");
  const [filterStatus, setFilterStatus] = useState("");
  const [search, setSearch] = useState("");
  const [tampilan, setTampilan] = useState<Tampilan>("tabel");
  const [tertutup, setTertutup] = useState<Set<string>>(new Set());

  const [buat, setBuat] = useState<{ induk: Jabatan | null } | null>(null);
  const [ubah, setUbah] = useState<Jabatan | null>(null);
  const [pindah, setPindah] = useState<Jabatan | null>(null);
  const [struktur, setStruktur] = useState<Jabatan | null>(null);
  const [status, setStatus] = useState<{
    item: Jabatan;
    aktif: boolean;
  } | null>(null);
  const [riwayat, setRiwayat] = useState<Jabatan | null>(null);

  const { fetchMyModules } = useMyModuleStore();
  const izin = useIzinHalaman();
  const [eksporJenis, setEksporJenis] = useState<"excel" | "pdf" | null>(null);

  const load = useCallback(async () => {
    try {
      const [jabatanRes, perusahaanRes, levelRes] = await Promise.all([
        getAllJabatan(),
        getOpsiPerusahaanJabatan(),
        getOpsiLevelJabatan(),
      ]);
      setItems(jabatanRes.data ?? []);
      setPerusahaan(perusahaanRes.data ?? []);
      setLevels(levelRes.data ?? []);
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  useEffect(() => {
    fetchMyModules();
  }, [fetchMyModules]);

  useEffect(() => {
    try {
      const tersimpan = localStorage.getItem(KUNCI_TAMPILAN);
      if (tersimpan === "tabel" || tersimpan === "pohon") {
        setTampilan(tersimpan);
      }
    } catch {
      // penyimpanan browser tidak tersedia, pakai tampilan bawaan
    }
  }, []);

  const pilihTampilan = (nilai: Tampilan) => {
    setTampilan(nilai);

    try {
      localStorage.setItem(KUNCI_TAMPILAN, nilai);
    } catch {
      // abaikan, pilihan hanya berlaku untuk sesi ini
    }
  };

  const refresh = async () => {
    setLoading(true);
    await load();
  };

  const tampil = useMemo(() => {
    const kata = search.trim().toLowerCase();

    return items.filter(
      (d) =>
        (!filterStatus || d.status === filterStatus) &&
        (!filterPerusahaan || d.kd_perusahaan === filterPerusahaan) &&
        (!filterLevel || d.kd_level_jabatan === filterLevel) &&
        (!kata ||
          d.nama_jabatan.toLowerCase().includes(kata) ||
          d.kode.toLowerCase().includes(kata) ||
          (d.nama_induk ?? "").toLowerCase().includes(kata) ||
          (d.nama_perusahaan ?? "").toLowerCase().includes(kata)),
    );
  }, [items, search, filterStatus, filterPerusahaan, filterLevel]);

  const deskripsiTampilan = useMemo(() => {
    const bagian: string[] = [];
    const p = perusahaan.find((x) => x.kd_perusahaan === filterPerusahaan);
    const l = levels.find((x) => x.kd_level_jabatan === filterLevel);

    if (p) bagian.push(`Perusahaan: ${p.nama}`);
    if (l) bagian.push(`Level: ${l.nama}`);
    if (filterStatus)
      bagian.push(`Status: ${filterStatus === "AKTIF" ? "Aktif" : "Nonaktif"}`);
    if (search.trim()) bagian.push(`Pencarian: "${search.trim()}"`);

    return bagian.join("; ");
  }, [perusahaan, levels, filterPerusahaan, filterLevel, filterStatus, search]);

  const kdTampil = useMemo(
    () => new Set(tampil.map((d) => d.kd_jabatan)),
    [tampil],
  );

  const adaInduk = (d: Jabatan) =>
    d.kd_induk !== null && kdTampil.has(d.kd_induk);

  const anak = useMemo(() => {
    const map = new Map<string | null, Jabatan[]>();

    for (const d of tampil) {
      const kunci =
        d.kd_induk !== null && kdTampil.has(d.kd_induk) ? d.kd_induk : null;
      map.set(kunci, [...(map.get(kunci) ?? []), d]);
    }

    map.forEach((list) =>
      list.sort((a, b) => a.nama_jabatan.localeCompare(b.nama_jabatan)),
    );

    return map;
  }, [tampil, kdTampil]);

  const grup = useMemo(
    () =>
      perusahaan
        .filter(
          (p) => !filterPerusahaan || p.kd_perusahaan === filterPerusahaan,
        )
        .map((p) => ({
          perusahaan: p,
          akar: tampil.filter(
            (d) =>
              d.kd_perusahaan === p.kd_perusahaan &&
              !(d.kd_induk !== null && kdTampil.has(d.kd_induk)),
          ),
        }))
        .filter((g) => g.akar.length > 0),
    [perusahaan, tampil, filterPerusahaan, kdTampil],
  );

  const toggleBuka = (kd: string) =>
    setTertutup((prev) => {
      const next = new Set(prev);
      if (next.has(kd)) next.delete(kd);
      else next.add(kd);
      return next;
    });

  const iconBtn = "rounded-lg p-1.5 transition";

  const renderNodes = (list: Jabatan[], kedalaman: number): ReactNode =>
    list.map((d) => {
      const kids = anak.get(d.kd_jabatan) ?? [];
      const terbuka = !tertutup.has(d.kd_jabatan);
      const aktif = d.status === "AKTIF";

      return (
        <div key={d.kd_jabatan}>
          <div
            className={`flex flex-wrap items-center gap-3 border-b border-gray-100 py-3 pr-4 transition hover:bg-yellow-300 ${
              aktif ? "" : "bg-gray-50/70"
            }`}
            style={{ paddingLeft: 16 + kedalaman * 28 }}>
            {kids.length > 0 ? (
              <button
                onClick={() => toggleBuka(d.kd_jabatan)}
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

            <Briefcase
              size={18}
              className={aktif ? "text-blue-500" : "text-gray-400"}
            />

            <div className="min-w-[200px] flex-1">
              <div className="flex flex-wrap items-center gap-2">
                <span
                  className={`font-medium ${aktif ? "text-gray-800" : "text-gray-400"}`}>
                  {d.nama_jabatan}
                </span>
                <span className="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-600">
                  {d.kode}
                </span>
                {d.nama_level && (
                  <span className="rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-700">
                    {d.nama_level} ({d.urutan_level})
                  </span>
                )}
                {d.jumlah_bawahan > 0 && (
                  <span className="rounded bg-green-100 px-1.5 py-0.5 text-xs text-green-700">
                    {d.jumlah_bawahan} bawahan
                  </span>
                )}
                {!aktif && (
                  <span className="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">
                    Nonaktif
                  </span>
                )}
              </div>

              {(d.keterangan || (d.kd_induk && !adaInduk(d))) && (
                <p className="mt-0.5 text-xs text-gray-500">
                  {d.kd_induk && !adaInduk(d) && d.nama_induk
                    ? `Atasan: ${d.nama_induk}`
                    : ""}
                  {d.kd_induk && !adaInduk(d) && d.nama_induk && d.keterangan
                    ? " · "
                    : ""}
                  {d.keterangan ?? ""}
                </p>
              )}
            </div>

            <div className="flex items-center gap-1">
              {aktif && izin.insert && (
                <button
                  onClick={() => setBuat({ induk: d })}
                  title="Tambah bawahan"
                  className={`${iconBtn} text-green-600 hover:bg-green-50`}>
                  <Plus size={18} />
                </button>
              )}

              <button
                onClick={() => setStruktur(d)}
                title="Lihat struktur (atasan dan bawahan)"
                className={`${iconBtn} text-indigo-500 hover:bg-indigo-50`}>
                <ListTree size={16} />
              </button>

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
                  title="Pindah atasan"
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

          {kids.length > 0 && terbuka && renderNodes(kids, kedalaman + 1)}
        </div>
      );
    });

  const columns = useMemo(
    () =>
      jabatanColumns({
        onTambahBawahan: (d) => setBuat({ induk: d }),
        onStruktur: setStruktur,
        onEdit: setUbah,
        onPindah: setPindah,
        onStatus: (d) => setStatus({ item: d, aktif: d.status !== "AKTIF" }),
        onRiwayat: setRiwayat,
        bisaInsert: izin.insert,
        bisaEdit: izin.edit,
        bisaHapus: izin.hapus,
      }),
    [izin.insert, izin.edit, izin.hapus],
  );

  const modal = (
    <>
      {buat && (
        <ModalCreateJabatan
          key={buat.induk?.kd_jabatan ?? "akar"}
          induk={buat.induk}
          kdPerusahaan={filterPerusahaan}
          perusahaanOptions={perusahaan}
          levelOptions={levels}
          semua={items}
          onClose={() => setBuat(null)}
          onSuccess={load}
        />
      )}
      {ubah && (
        <ModalEditJabatan
          key={ubah.kd_jabatan}
          item={ubah}
          levelOptions={levels}
          semua={items}
          onClose={() => setUbah(null)}
          onSuccess={load}
        />
      )}
      {pindah && (
        <ModalIndukJabatan
          key={pindah.kd_jabatan}
          item={pindah}
          semua={items}
          onClose={() => setPindah(null)}
          onSuccess={load}
        />
      )}
      {struktur && (
        <ModalStrukturJabatan
          key={struktur.kd_jabatan}
          item={struktur}
          semua={items}
          onClose={() => setStruktur(null)}
        />
      )}
      {status && (
        <ModalStatusJabatan
          key={status.item.kd_jabatan}
          item={status.item}
          aktif={status.aktif}
          bawahanAktif={status.item.jumlah_bawahan_aktif}
          onClose={() => setStatus(null)}
          onSuccess={load}
        />
      )}
      {riwayat && (
        <ModalRiwayatJabatan
          key={riwayat.kd_jabatan}
          item={riwayat}
          onClose={() => setRiwayat(null)}
        />
      )}
      {eksporJenis === "excel" && (
        <ModalExportJabatanExcel
          semua={items}
          tampil={tampil}
          deskripsiTampilan={deskripsiTampilan}
          perusahaan={perusahaan}
          onClose={() => setEksporJenis(null)}
        />
      )}
      {eksporJenis === "pdf" && (
        <ModalExportJabatanPdf
          semua={items}
          tampil={tampil}
          deskripsiTampilan={deskripsiTampilan}
          perusahaan={perusahaan}
          onClose={() => setEksporJenis(null)}
        />
      )}
    </>
  );

  if (loading && items.length === 0 && perusahaan.length === 0) {
    return (
      <div className="flex items-center justify-center gap-2 py-24 text-gray-500">
        <LoaderCircle size={20} className="animate-spin" />
        <span>Memuat data...</span>
      </div>
    );
  }

  const bisaTambah = perusahaan.length > 0 && levels.length > 0;

  return (
    <div className="space-y-6">
      {modal}

      <div className="flex flex-wrap items-center justify-end gap-3">
        {izin.export && items.length > 0 && (
          <>
            <button
              onClick={() => setEksporJenis("excel")}
              className="inline-flex items-center gap-2 rounded-xl border border-green-600 px-4 py-2 text-sm font-medium text-green-700 transition hover:bg-green-50">
              <FileSpreadsheet size={18} className="text-green-600" />
              <span>Excel</span>
            </button>
            <button
              onClick={() => setEksporJenis("pdf")}
              className="inline-flex items-center gap-2 rounded-xl border border-red-500 px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
              <FileText size={18} className="text-red-500" />
              <span>PDF</span>
            </button>
          </>
        )}

        {izin.insert && bisaTambah && (
          <button
            onClick={() => setBuat({ induk: null })}
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600">
            <Plus size={18} />
            <span>Tambah Jabatan</span>
          </button>
        )}
      </div>
      {levels.length === 0 && (
        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
          Belum ada level jabatan yang aktif. Setiap jabatan harus memilih satu
          level, jadi{" "}
          <Link
            href={urlHalaman(slug, "level-jabatan")}
            className="font-medium underline">
            buat level jabatan
          </Link>{" "}
          terlebih dahulu.
        </div>
      )}

      {perusahaan.length === 0 ? (
        <div className="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-600 shadow-sm">
          Belum ada perusahaan yang dapat Anda kelola. Jabatan dibuat di dalam
          perusahaan, jadi buat perusahaan terlebih dahulu di menu Perusahaan
          &amp; Cabang, atau hubungi admin jika Anda belum ditempatkan di
          perusahaan mana pun.
        </div>
      ) : items.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
          <p className="font-medium text-gray-800">Belum ada jabatan</p>
          <p className="mx-auto mt-1 max-w-md text-sm text-gray-500">
            Klik <b>Tambah Jabatan</b> untuk membuat jabatan pertama, atau
            masukkan banyak sekaligus lewat menu Import Data.
          </p>
        </div>
      ) : (
        <>
          <Toolbar
            search={search}
            setSearch={setSearch}
            totalData={tampil.length}
            loading={loading}
            onRefresh={refresh}>
            <div className="flex flex-wrap items-center justify-end gap-3">
              <div className="w-60">
                <SearchSelect
                  id="filter-perusahaan-jabatan"
                  options={perusahaan.map((p) => ({
                    value: p.kd_perusahaan,
                    label: `${p.nama} [${p.kode_cabang}]`,
                  }))}
                  value={filterPerusahaan}
                  onChange={setFilterPerusahaan}
                  placeholder="Semua perusahaan"
                />
              </div>

              <div className="w-48">
                <SearchSelect
                  id="filter-level-jabatan"
                  options={levels.map((l) => ({
                    value: l.kd_level_jabatan,
                    label: `${l.urutan}. ${l.nama}`,
                  }))}
                  value={filterLevel}
                  onChange={setFilterLevel}
                  placeholder="Semua level"
                />
              </div>

              <select
                value={filterStatus}
                onChange={(e) => setFilterStatus(e.target.value)}
                className="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">Semua status</option>
                <option value="AKTIF">Aktif</option>
                <option value="TIDAK">Nonaktif</option>
              </select>

              <div className="inline-flex overflow-hidden rounded-xl border border-gray-300 bg-white text-sm">
                <button
                  type="button"
                  onClick={() => pilihTampilan("tabel")}
                  title="Tampilan tabel"
                  className={`inline-flex items-center gap-1.5 px-3 py-2 transition ${
                    tampilan === "tabel"
                      ? "bg-blue-500 text-white"
                      : "text-gray-700 hover:bg-gray-100"
                  }`}>
                  <Table2 size={16} />
                  <span>Tabel</span>
                </button>
                <button
                  type="button"
                  onClick={() => pilihTampilan("pohon")}
                  title="Tampilan pohon"
                  className={`inline-flex items-center gap-1.5 border-l border-gray-300 px-3 py-2 transition ${
                    tampilan === "pohon"
                      ? "bg-blue-500 text-white"
                      : "text-gray-700 hover:bg-gray-100"
                  }`}>
                  <ListTree size={16} />
                  <span>Pohon</span>
                </button>
              </div>
            </div>
          </Toolbar>

          {tampilan === "tabel" ? (
            <DataTable
              columns={columns}
              data={tampil}
              loading={loading}
              title="Daftar Jabatan"
              description="Semua jabatan, bisa dicari, diurutkan, dan difilter"
            />
          ) : grup.length === 0 ? (
            <div className="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-600 shadow-sm">
              Tidak ada jabatan yang cocok dengan filter.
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
        </>
      )}

      <HelpPanel title="Keterangan tampilan dan tombol">
        <p>
          Gunakan tombol <b>Tabel</b> untuk mencari dan mengurutkan jabatan,
          atau <b>Pohon</b> untuk melihat susunan atasan dan bawahan. Pilihan
          Anda diingat oleh browser.
        </p>
        <ul className="space-y-1">
          <li>
            <Plus size={14} className="mr-1 inline text-green-600" />
            Tambah bawahan langsung di bawah jabatan tersebut
          </li>
          <li>
            <ListTree size={14} className="mr-1 inline text-indigo-500" />
            Lihat struktur: siapa atasannya sampai ke puncak, dan siapa saja
            bawahannya
          </li>
          <li>
            <Pencil size={14} className="mr-1 inline text-blue-500" />
            Ubah kode, nama, level, atau keterangan
          </li>
          <li>
            <ArrowRightLeft size={14} className="mr-1 inline text-gray-500" />
            Pindah ke bawah atasan lain dalam perusahaan yang sama
          </li>
          <li>
            <PowerOff size={14} className="mr-1 inline text-red-500" />
            Nonaktifkan (data tidak dihapus, nama boleh dipakai lagi)
          </li>
          <li>
            <History size={14} className="mr-1 inline text-gray-500" />
            Lihat riwayat perubahan
          </li>
        </ul>
        <p className="mt-2 text-gray-500">
          Kode dan nama jabatan hanya perlu unik di antara jabatan aktif pada
          satu perusahaan. Peringatan kuning soal level hanya pengingat, data
          tetap bisa disimpan.
        </p>
      </HelpPanel>
    </div>
  );
}
