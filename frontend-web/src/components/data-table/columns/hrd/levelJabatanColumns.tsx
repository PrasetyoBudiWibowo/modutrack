"use client";

import { ColumnDef } from "@tanstack/react-table";
import {
  ArrowUp,
  ArrowDown,
  ArrowUpDown,
  Pencil,
  ToggleLeft,
  ToggleRight,
} from "lucide-react";
import type { LevelJabatan } from "@/service/hrd/levelJabatanService";

interface Props {
  onEdit: (item: LevelJabatan) => void;
  onToggle: (item: LevelJabatan) => void;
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

export const levelJabatanColumns = ({
  onEdit,
  onToggle,
  bisaEdit = true,
  bisaHapus = true,
}: Props): ColumnDef<LevelJabatan>[] => [
  {
    id: "no",
    header: "No",
    enableSorting: false,
    cell: ({ row, table }) => {
      const { pageIndex, pageSize } = table.getState().pagination;
      return pageIndex * pageSize + row.index + 1;
    },
  },
  {
    accessorKey: "urutan",
    enableSorting: true,
    header: headerUrut("Urutan"),
    cell: ({ row }) => (
      <span className="inline-flex h-7 min-w-7 items-center justify-center rounded-lg bg-blue-50 px-2 text-sm font-semibold text-blue-700">
        {row.original.urutan}
      </span>
    ),
  },
  {
    accessorKey: "kode",
    enableSorting: true,
    header: headerUrut("Kode"),
    cell: ({ row }) => (
      <span className="font-mono text-sm">{row.original.kode}</span>
    ),
  },
  {
    accessorKey: "nama",
    enableSorting: true,
    header: headerUrut("Nama Level"),
    cell: ({ row }) => <span className="font-medium">{row.original.nama}</span>,
  },
  {
    accessorKey: "keterangan",
    enableSorting: false,
    header: "Keterangan",
    cell: ({ row }) => (
      <span className="text-gray-600">{row.original.keterangan || "-"}</span>
    ),
  },
  {
    accessorKey: "status",
    enableSorting: false,
    header: "Status",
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
    header: "Aksi",
    cell: ({ row }) => (
      <div className="flex items-center gap-2">
        {bisaEdit && (
          <button
            onClick={() => onEdit(row.original)}
            title="Ubah"
            className="rounded-lg p-1.5 text-blue-500 transition hover:bg-blue-50">
            <Pencil size={16} />
          </button>
        )}
        {bisaHapus && (
          <button
            onClick={() => onToggle(row.original)}
            title={row.original.status === "AKTIF" ? "Nonaktifkan" : "Aktifkan"}
            className={`rounded-lg p-1.5 transition ${
              row.original.status === "AKTIF"
                ? "text-green-500 hover:bg-green-50"
                : "text-gray-400 hover:bg-gray-50"
            }`}>
            {row.original.status === "AKTIF" ? (
              <ToggleRight size={20} />
            ) : (
              <ToggleLeft size={20} />
            )}
          </button>
        )}
      </div>
    ),
  },
];
