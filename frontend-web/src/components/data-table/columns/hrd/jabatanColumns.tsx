"use client";

import { ColumnDef } from "@tanstack/react-table";
import {
  ArrowDown,
  ArrowRightLeft,
  ArrowUp,
  ArrowUpDown,
  History,
  ListTree,
  Pencil,
  Plus,
  Power,
  PowerOff,
} from "lucide-react";
import type { Jabatan } from "@/service/hrd/jabatanService";

interface Props {
  onTambahBawahan: (item: Jabatan) => void;
  onStruktur: (item: Jabatan) => void;
  onEdit: (item: Jabatan) => void;
  onPindah: (item: Jabatan) => void;
  onStatus: (item: Jabatan) => void;
  onRiwayat: (item: Jabatan) => void;
  bisaInsert?: boolean;
  bisaEdit?: boolean;
  bisaHapus?: boolean;
}

const headerUrut = (label: string) =>
  function HeaderUrut({
    column,
  }: {
    column: {
      getIsSorted: () => false | "asc" | "desc";
      toggleSorting: (desc?: boolean) => void;
    };
  }) {
    return (
      <button
        onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}
        className="flex items-center gap-1 hover:text-gray-900">
        {label}
        {column.getIsSorted() === "asc" ? (
          <ArrowUp size={14} />
        ) : column.getIsSorted() === "desc" ? (
          <ArrowDown size={14} />
        ) : (
          <ArrowUpDown size={14} className="text-gray-400" />
        )}
      </button>
    );
  };

const iconBtn = "rounded-lg p-1.5 transition";

export const jabatanColumns = ({
  onTambahBawahan,
  onStruktur,
  onEdit,
  onPindah,
  onStatus,
  onRiwayat,
  bisaInsert = true,
  bisaEdit = true,
  bisaHapus = true,
}: Props): ColumnDef<Jabatan>[] => [
  {
    id: "no",
    header: "No",
    enableSorting: false,
    enableHiding: false,
    cell: ({ row, table }) => {
      const { pageIndex, pageSize } = table.getState().pagination;
      return pageIndex * pageSize + row.index + 1;
    },
  },
  {
    id: "perusahaan",
    accessorFn: (j) => j.nama_perusahaan ?? "",
    enableSorting: true,
    header: headerUrut("Perusahaan"),
    cell: ({ row }) => (
      <div className="flex items-center gap-2">
        <span>{row.original.nama_perusahaan ?? "-"}</span>
        {row.original.kode_cabang && (
          <span className="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-600">
            {row.original.kode_cabang}
          </span>
        )}
      </div>
    ),
  },
  {
    id: "kode",
    accessorFn: (j) => j.kode,
    enableSorting: true,
    header: headerUrut("Kode"),
    cell: ({ row }) => (
      <span className="font-mono text-sm">{row.original.kode}</span>
    ),
  },
  {
    id: "jabatan",
    accessorFn: (j) => j.nama_jabatan,
    enableSorting: true,
    enableHiding: false,
    header: headerUrut("Nama Jabatan"),
    cell: ({ row }) => (
      <div>
        <span
          className={`font-medium ${
            row.original.status === "AKTIF" ? "" : "text-gray-400"
          }`}>
          {row.original.nama_jabatan}
        </span>
        {row.original.keterangan && (
          <p className="max-w-xs truncate text-xs text-gray-500">
            {row.original.keterangan}
          </p>
        )}
      </div>
    ),
  },
  {
    id: "level",
    accessorFn: (j) => j.urutan_level ?? 999,
    enableSorting: true,
    header: headerUrut("Level"),
    cell: ({ row }) =>
      row.original.nama_level ? (
        <span className="rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-700">
          {row.original.nama_level} ({row.original.urutan_level})
        </span>
      ) : (
        "-"
      ),
  },
  {
    id: "atasan",
    accessorFn: (j) => j.nama_induk ?? "",
    enableSorting: true,
    header: headerUrut("Atasan"),
    cell: ({ row }) => (
      <span className="text-gray-600">{row.original.nama_induk ?? "-"}</span>
    ),
  },
  {
    id: "bawahan",
    accessorFn: (j) => j.jumlah_bawahan,
    enableSorting: true,
    header: headerUrut("Bawahan"),
    cell: ({ row }) =>
      row.original.jumlah_bawahan > 0 ? (
        <span className="rounded bg-green-100 px-1.5 py-0.5 text-xs text-green-700">
          {row.original.jumlah_bawahan}
        </span>
      ) : (
        <span className="text-gray-400">0</span>
      ),
  },
  {
    id: "status",
    accessorFn: (j) => j.status,
    enableSorting: true,
    header: headerUrut("Status"),
    cell: ({ row }) => (
      <span
        className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
          row.original.status === "AKTIF"
            ? "bg-green-100 text-green-700"
            : "bg-red-100 text-red-700"
        }`}>
        {row.original.status === "AKTIF" ? "Aktif" : "Nonaktif"}
      </span>
    ),
  },
  {
    id: "aksi",
    enableSorting: false,
    enableHiding: false,
    header: "Aksi",
    cell: ({ row }) => {
      const d = row.original;
      const aktif = d.status === "AKTIF";

      return (
        <div className="flex items-center gap-1">
          {aktif && bisaInsert && (
            <button
              onClick={() => onTambahBawahan(d)}
              title="Tambah bawahan"
              className={`${iconBtn} text-green-600 hover:bg-green-50`}>
              <Plus size={18} />
            </button>
          )}

          <button
            onClick={() => onStruktur(d)}
            title="Lihat struktur (atasan dan bawahan)"
            className={`${iconBtn} text-indigo-500 hover:bg-indigo-50`}>
            <ListTree size={16} />
          </button>

          {bisaEdit && (
            <button
              onClick={() => onEdit(d)}
              title="Ubah"
              className={`${iconBtn} text-blue-500 hover:bg-blue-50`}>
              <Pencil size={16} />
            </button>
          )}

          {aktif && bisaEdit && (
            <button
              onClick={() => onPindah(d)}
              title="Pindah atasan"
              className={`${iconBtn} text-gray-500 hover:bg-gray-100`}>
              <ArrowRightLeft size={16} />
            </button>
          )}

          {bisaHapus && (
            <button
              onClick={() => onStatus(d)}
              title={aktif ? "Nonaktifkan" : "Aktifkan kembali"}
              className={`${iconBtn} ${
                aktif
                  ? "text-red-500 hover:bg-red-50"
                  : "text-green-600 hover:bg-green-50"
              }`}>
              {aktif ? <PowerOff size={16} /> : <Power size={16} />}
            </button>
          )}

          <button
            onClick={() => onRiwayat(d)}
            title="Riwayat"
            className={`${iconBtn} text-gray-500 hover:bg-gray-100`}>
            <History size={16} />
          </button>
        </div>
      );
    },
  },
];
