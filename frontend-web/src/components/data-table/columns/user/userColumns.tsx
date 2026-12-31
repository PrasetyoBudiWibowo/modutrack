"use client";

import { ColumnDef } from "@tanstack/react-table";
import {
  ArrowUp,
  ArrowDown,
  ArrowUpDown,
  Ban,
  History,
  KeyRound,
  ShieldCheck,
  UserCheck,
  UserX,
  Pencil,
  FileText,
  CalendarPlus,
  Smartphone,
} from "lucide-react";
import Swal from "sweetalert2";
import type { ManagedUser } from "@/service/user/userManagementService";
import {
  formatDateTime,
  formatTanggal,
  getUserState,
  sisaHari,
  type UserState,
} from "@/src/lib/userStatus";
import UserAvatar from "@/src/components/ui/common/UserAvatar";
import AvatarKaryawan from "@/src/features/hrd/karyawan/AvatarKaryawan";
import { bukaBuktiUser } from "@/service/user/userBaruService";
import { getErrorMessage } from "@/src/lib/errorMessage";

interface Props {
  onToggleStatus: (item: ManagedUser) => void;
  onBlokir: (item: ManagedUser) => void;
  onCabut: (item: ManagedUser) => void;
  onRiwayat: (item: ManagedUser) => void;
  onEdit: (item: ManagedUser) => void;
  onResetPassword: (item: ManagedUser) => void;
  onPerpanjang: (item: ManagedUser) => void;
  onPlatform: (item: ManagedUser) => void;
}

const BADGE: Record<UserState, { label: string; className: string }> = {
  AKTIF: { label: "Aktif", className: "bg-green-100 text-green-700" },
  NONAKTIF: { label: "Nonaktif", className: "bg-gray-100 text-gray-600" },
  SUSPEND: { label: "Suspend", className: "bg-amber-100 text-amber-700" },
  DIBLOKIR: { label: "Diblokir", className: "bg-red-100 text-red-700" },
  MENUNGGU: { label: "Menunggu persetujuan", className: "bg-yellow-100 text-yellow-800" },
  DITOLAK: { label: "Ditolak", className: "bg-red-100 text-red-700" },
};

export const userColumns = ({
  onToggleStatus,
  onBlokir,
  onCabut,
  onRiwayat,
  onEdit,
  onResetPassword,
  onPerpanjang,
  onPlatform,
}: Props): ColumnDef<ManagedUser>[] => [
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
    accessorKey: "user_name",
    enableSorting: true,
    header: ({ column }) => (
      <button
        onClick={() => column.toggleSorting(column.getIsSorted() === "asc")}
        className="flex items-center gap-1 hover:text-gray-900"
      >
        User Name
        {column.getIsSorted() === "asc" ? (
          <ArrowUp size={14} />
        ) : column.getIsSorted() === "desc" ? (
          <ArrowDown size={14} />
        ) : (
          <ArrowUpDown size={14} className="text-gray-400" />
        )}
      </button>
    ),
    cell: ({ row }) => {
      const u = row.original;

      return (
        <div className="flex items-center gap-3">
          {u.asal_akun === "KARYAWAN" ? (
            // Akun dari karyawan memakai foto karyawan; bila belum ada, gambar default
            <AvatarKaryawan url={u.foto_karyawan_url} nama={u.user_name} ukuran={32} />
          ) : (
            <div
              className="flex h-8 w-8 flex-shrink-0 items-center justify-center overflow-hidden
                rounded-full bg-gray-100 text-xs font-semibold text-gray-500"
            >
              {u.foto_url ? (
                <UserAvatar name={u.user_name} src={u.foto_url} className="h-8 w-8 text-xs" />
              ) : (
                u.user_name.charAt(0)
              )}
            </div>
          )}
          <span className="font-medium">
            {u.user_name}
            {u.is_self && <span className="ml-2 text-xs font-normal text-gray-400">(Anda)</span>}
          </span>
        </div>
      );
    },
  },
  {
    accessorKey: "level_user",
    enableSorting: false,
    header: "Level",
    cell: ({ row }) => row.original.level_user ?? "-",
  },
  {
    id: "asal",
    enableSorting: false,
    header: "Asal Akun",
    cell: ({ row }) => {
      const u = row.original;

      if (u.asal_akun === "KARYAWAN") {
        return (
          <div>
            <span
              className="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs
                font-medium text-blue-700"
            >
              Karyawan
            </span>
            {u.karyawan && (
              <p className="mt-0.5 text-xs text-gray-500">
                {u.karyawan.nama_lengkap} · {u.karyawan.nomor_induk}
              </p>
            )}
            {u.karyawan?.status_kerja === "KELUAR" && (
              <p className="text-xs text-red-500">Karyawan sudah keluar</p>
            )}
            {u.bukti && (
              <button
                type="button"
                onClick={() =>
                  bukaBuktiUser(u.kd_user).catch((error) =>
                    Swal.fire({
                      icon: "error",
                      title: "Gagal",
                      text: getErrorMessage(error),
                    }),
                  )
                }
                className="mt-0.5 flex items-center gap-1 text-xs text-blue-600 hover:underline"
              >
                <FileText size={12} />
                Lihat berkas
              </button>
            )}
          </div>
        );
      }

      return (
        <div>
          <span
            className="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs
              font-medium text-purple-700"
          >
            Manual
          </span>
          {u.bukti ? (
            <button
              type="button"
              onClick={() =>
                bukaBuktiUser(u.kd_user).catch((error) =>
                  Swal.fire({
                    icon: "error",
                    title: "Gagal",
                    text: getErrorMessage(error),
                  }),
                )
              }
              className="mt-0.5 flex items-center gap-1 text-xs text-blue-600 hover:underline"
            >
              <FileText size={12} />
              Lihat bukti
            </button>
          ) : (
            <p className="mt-0.5 text-xs text-amber-600">Belum ada bukti</p>
          )}
        </div>
      );
    },
  },
  {
    id: "status",
    enableSorting: false,
    header: "Status",
    cell: ({ row }) => {
      const u = row.original;
      const state = getUserState(u);
      const badge = BADGE[state];

      return (
        <div>
          <span
            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
              ${badge.className}`}
          >
            {badge.label}
          </span>
          {state === "SUSPEND" && u.blokir_aktif?.selesai_at && (
            <p className="mt-0.5 text-xs text-gray-400">
              s/d {formatDateTime(u.blokir_aktif.selesai_at)}
            </p>
          )}
          {u.asal_akun === "MANUAL" && u.berlaku_sampai && (
            <p
              className={`mt-0.5 text-xs ${
                (sisaHari(u.berlaku_sampai) ?? 0) < 0
                  ? "text-red-500"
                  : (sisaHari(u.berlaku_sampai) ?? 99) <= 7
                    ? "text-amber-600"
                    : "text-gray-400"
              }`}
            >
              {(sisaHari(u.berlaku_sampai) ?? 0) < 0 ? "Kedaluwarsa " : "Berlaku s/d "}
              {formatTanggal(u.berlaku_sampai)}
            </p>
          )}
        </div>
      );
    },
  },
  {
    id: "akses_login",
    enableSorting: false,
    header: "Boleh Login Di",
    cell: ({ row }) => {
      const u = row.original;

      // Super admin selalu boleh di kedua platform
      const web = u.is_super_admin || u.boleh_login_web !== "TIDAK";
      const android = u.is_super_admin || u.boleh_login_android !== "TIDAK";

      return (
        <div className="flex flex-wrap gap-1">
          {[
            { label: "Web", aktif: web },
            { label: "Android", aktif: android },
          ].map((p) => (
            <span
              key={p.label}
              className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${
                p.aktif ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-400 line-through"
              }`}
            >
              {p.label}
            </span>
          ))}
        </div>
      );
    },
  },
  {
    accessorKey: "login_terakhir",
    enableSorting: false,
    header: "Login Terakhir",
    cell: ({ row }) => row.original.login_terakhir ?? "-",
  },
  {
    id: "aksi",
    enableSorting: false,
    header: "Aksi",
    cell: ({ row }) => {
      const u = row.original;
      const state = getUserState(u);
      const locked = u.is_self || u.is_super_admin;
      const blocked = state === "SUSPEND" || state === "DIBLOKIR";
      const karyawanKeluar = u.karyawan?.status_kerja === "KELUAR";
      const belumDiputuskan = state === "MENUNGGU" || state === "DITOLAK";
      const bisaPerpanjang =
        u.asal_akun === "MANUAL" && (u.status_user === "ACTIVE" || u.status_user === "INACTIVE");

      return (
        <div className="flex items-center gap-1">
          {locked ? (
            <span className="flex items-center gap-1 px-2 text-xs text-gray-400">
              <ShieldCheck size={14} />
              {u.is_self ? "Akun Anda" : "Super Admin"}
            </span>
          ) : belumDiputuskan ? (
            <span className="px-2 text-xs text-gray-400">
              {state === "MENUNGGU" ? "Lihat tab Permintaan akun" : "Permintaan ditolak"}
            </span>
          ) : (
            <>
              <button
                onClick={() => onResetPassword(u)}
                title="Reset password"
                className="rounded-lg p-1.5 text-amber-500 transition hover:bg-amber-50"
              >
                <KeyRound size={18} />
              </button>

              {!blocked && (
                <button
                  onClick={() => onToggleStatus(u)}
                  disabled={state === "NONAKTIF" && karyawanKeluar}
                  title={
                    state === "NONAKTIF"
                      ? karyawanKeluar
                        ? "Karyawan sudah keluar, akun tidak dapat diaktifkan"
                        : "Aktifkan"
                      : "Nonaktifkan"
                  }
                  className={`rounded-lg p-1.5 transition disabled:cursor-not-allowed
                    disabled:opacity-40 ${
                      state === "NONAKTIF"
                        ? "text-green-600 hover:bg-green-50"
                        : "text-gray-500 hover:bg-gray-100"
                    }`}
                >
                  {state === "NONAKTIF" ? <UserCheck size={18} /> : <UserX size={18} />}
                </button>
              )}

              {blocked ? (
                <button
                  onClick={() => onCabut(u)}
                  title="Cabut blokir"
                  className="rounded-lg p-1.5 text-green-600 transition hover:bg-green-50"
                >
                  <ShieldCheck size={18} />
                </button>
              ) : (
                <button
                  onClick={() => onBlokir(u)}
                  title="Blokir"
                  className="rounded-lg p-1.5 text-red-500 transition hover:bg-red-50"
                >
                  <Ban size={18} />
                </button>
              )}
              <button
                onClick={() => onPlatform(u)}
                title="Atur boleh login di Web / Android"
                className="rounded-lg p-1.5 text-teal-600 transition hover:bg-teal-50"
              >
                <Smartphone size={18} />
              </button>
              {bisaPerpanjang && (
                <button
                  onClick={() => onPerpanjang(u)}
                  title="Perpanjang masa berlaku"
                  className="rounded-lg p-1.5 text-purple-600 transition hover:bg-purple-50"
                >
                  <CalendarPlus size={18} />
                </button>
              )}
            </>
          )}

          {!belumDiputuskan && (
            <button
              onClick={() => onEdit(u)}
              title="Edit user"
              className="rounded-lg p-1.5 text-blue-500 transition hover:bg-blue-50"
            >
              <Pencil size={18} />
            </button>
          )}

          <button
            onClick={() => onRiwayat(u)}
            title="Riwayat blokir"
            className="rounded-lg p-1.5 text-blue-500 transition hover:bg-blue-50"
          >
            <History size={18} />
          </button>
        </div>
      );
    },
  },
];
