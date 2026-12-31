"use client";

import { useCallback, useEffect, useMemo, useState } from "react";
import { Plus } from "lucide-react";
import Swal from "sweetalert2";
import Toolbar from "@/src/components/data-table/toolbar";
import { DataTable } from "@/src/components/data-table/data-table";
import { levelJabatanColumns } from "@/src/components/data-table/columns/hrd/levelJabatanColumns";
import ModalCreateLevelJabatan from "@/src/components/ui/hrd/level-jabatan/ModalCreateLevelJabatan";
import ModalEditLevelJabatan from "@/src/components/ui/hrd/level-jabatan/ModalEditLevelJabatan";
import HelpPanel from "@/src/components/ui/common/HelpPanel";
import {
  getLevelJabatan,
  toggleLevelJabatan,
  type LevelJabatan,
} from "@/service/hrd/levelJabatanService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { useIzinHalaman } from "@/src/lib/useIzinHalaman";

export default function LevelJabatanPage() {
  const izin = useIzinHalaman();
  const [items, setItems] = useState<LevelJabatan[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [buat, setBuat] = useState(false);
  const [ubah, setUbah] = useState<LevelJabatan | null>(null);

  const load = useCallback(async () => {
    try {
      const res = await getLevelJabatan();
      setItems(res.data ?? []);
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  const refresh = async () => {
    setLoading(true);
    await load();
  };

  const filtered = useMemo(() => {
    const kata = search.toLowerCase();
    return items.filter(
      (l) =>
        l.nama.toLowerCase().includes(kata) ||
        l.kode.toLowerCase().includes(kata),
    );
  }, [items, search]);

  const handleToggle = useCallback(
    async (l: LevelJabatan) => {
      const aktif = l.status === "AKTIF";

      const confirm = await Swal.fire({
        title: aktif ? "Nonaktifkan level?" : "Aktifkan level?",
        text: `${l.nama} (urutan ${l.urutan})`,
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Ya",
        cancelButtonText: "Batal",
      });

      if (!confirm.isConfirmed) return;

      try {
        const result = await toggleLevelJabatan(l.kd_level_jabatan);

        if (!result.status) {
          Swal.fire({ icon: "error", title: "Gagal", text: result.message });
          return;
        }

        Swal.fire({
          icon: "success",
          title: "Berhasil",
          text: result.message,
          timer: 1500,
          showConfirmButton: false,
        });
        await load();
      } catch (error) {
        Swal.fire({
          icon: "error",
          title: "Gagal",
          text: getErrorMessage(error),
        });
      }
    },
    [load],
  );

  const columns = useMemo(
    () =>
      levelJabatanColumns({
        onEdit: setUbah,
        onToggle: handleToggle,
        bisaEdit: izin.edit,
        bisaHapus: izin.hapus,
      }),
    [handleToggle, izin.edit, izin.hapus],
  );

  const kosong = !loading && items.length === 0;

  return (
    <div className="space-y-6">
      {buat && (
        <ModalCreateLevelJabatan
          onClose={() => setBuat(false)}
          onSuccess={load}
        />
      )}

      {ubah && (
        <ModalEditLevelJabatan
          key={ubah.kd_level_jabatan}
          item={ubah}
          onClose={() => setUbah(null)}
          onSuccess={load}
        />
      )}

      <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Level Jabatan</h1>
          <p className="mt-1 text-sm text-gray-500">
            Tingkatan jabatan yang berlaku untuk semua perusahaan
          </p>
        </div>

        {izin.insert && (
          <button
            onClick={() => setBuat(true)}
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600">
            <Plus size={18} />
            <span>Tambah Level</span>
          </button>
        )}
      </div>

      {kosong && (
        <div className="rounded-2xl border border-dashed border-gray-300 bg-white p-10 text-center">
          <p className="font-medium text-gray-800">Belum ada level jabatan</p>
          <p className="mx-auto mt-1 max-w-md text-sm text-gray-500">
            Level dipakai untuk mengelompokkan jabatan, misalnya Direktur,
            Manajer, Supervisor, dan Staf. Buat level pertama Anda.
          </p>
          {izin.insert ? (
            <button
              onClick={() => setBuat(true)}
              className="mt-5 inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-600">
              <Plus size={18} />
              <span>Buat Level Pertama</span>
            </button>
          ) : izin.siap ? (
            <p className="mt-4 text-sm text-gray-500">
              Anda tidak punya izin menambah level. Hubungi admin untuk membuatnya.
            </p>
          ) : null}
        </div>
      )}

      <HelpPanel title="Cara mengisi">
        <p>
          Level adalah tingkatan jabatan dan berlaku sama untuk semua
          perusahaan. Setiap jabatan nanti memilih satu level.
        </p>
        <ol className="list-decimal space-y-1 pl-5">
          <li>
            Isi urutan dengan angka. Angka 1 adalah level tertinggi, makin besar
            angkanya makin rendah levelnya.
          </li>
          <li>
            Contoh: 1 Direktur, 2 Manajer, 3 Supervisor, 4 Staf. Anda bebas
            memakai istilah sendiri.
          </li>
          <li>
            Kode dan nama tidak boleh sama dengan level lain, huruf besar atau
            kecil dianggap sama.
          </li>
        </ol>
        <p className="text-gray-500">
          Level tidak dihapus, hanya dinonaktifkan, supaya data lama tetap
          terbaca.
        </p>
      </HelpPanel>

      {!kosong && (
        <>
          <Toolbar
            search={search}
            setSearch={setSearch}
            totalData={filtered.length}
            loading={loading}
            onRefresh={refresh}
          />

          <DataTable
            columns={columns}
            data={filtered}
            loading={loading}
            title="Daftar Level"
            description="Level jabatan dari yang tertinggi (urutan 1) ke bawah"
          />
        </>
      )}
    </div>
  );
}
