"use client";

import { useCallback, useEffect, useMemo, useState } from "react";
import { Plus } from "lucide-react";
import Swal from "sweetalert2";
import SearchSelect from "@/src/components/ui/common/SearchSelect";
import Toolbar from "@/src/components/data-table/toolbar";
import { DataTable } from "@/src/components/data-table/data-table";
import { userColumns } from "@/src/components/data-table/columns/user/userColumns";
import ModalBlokirUser from "@/src/components/ui/user/modal/ModalBlokirUser";
import ModalCabutBlokir from "@/src/components/ui/user/modal/ModalCabutBlokir";
import ModalRiwayatBlokir from "@/src/components/ui/user/modal/ModalRiwayatBlokir";
import ModalEditUser from "@/src/components/ui/user/modal/ModalEditUser";
import ModalCreateUser from "@/src/components/ui/user/modal/ModalCreateUser";
import ModalResetPassword from "@/src/components/ui/user/modal/ModalResetPassword";
import ModalPerpanjangAkun from "@/src/components/ui/user/modal/ModalPerpanjangAkun";
import PanelPermintaanAkun from "@/src/components/ui/user/PanelPermintaanAkun";
import ModalAksesPlatform from "@/src/components/ui/user/modal/ModalAksesPlatform";
import {
  aktifkanUser,
  getManagedUsers,
  nonaktifkanUser,
  type ManagedUser,
} from "@/service/user/userManagementService";
import { getErrorMessage } from "@/src/lib/errorMessage";
import { getUserState, type UserState } from "@/src/lib/userStatus";

const STATUS_OPTIONS = [
  { value: "AKTIF", label: "Aktif" },
  { value: "NONAKTIF", label: "Nonaktif" },
  { value: "SUSPEND", label: "Suspend" },
  { value: "DIBLOKIR", label: "Diblokir" },
  { value: "MENUNGGU", label: "Menunggu persetujuan" },
  { value: "DITOLAK", label: "Ditolak" },
];

export default function UsersPage() {
  const [users, setUsers] = useState<ManagedUser[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [filterStatus, setFilterStatus] = useState<"" | UserState>("");
  const [editTarget, setEditTarget] = useState<ManagedUser | null>(null);
  const [showCreate, setShowCreate] = useState(false);
  const [resetTarget, setResetTarget] = useState<ManagedUser | null>(null);
  const [perpanjangTarget, setPerpanjangTarget] = useState<ManagedUser | null>(null);
  const [platformTarget, setPlatformTarget] = useState<ManagedUser | null>(null);
  const [tab, setTab] = useState<"USER" | "PERMINTAAN">("USER");
  const [jumlahMenunggu, setJumlahMenunggu] = useState(0);

  const [blokirTarget, setBlokirTarget] = useState<ManagedUser | null>(null);
  const [cabutTarget, setCabutTarget] = useState<ManagedUser | null>(null);
  const [riwayatTarget, setRiwayatTarget] = useState<ManagedUser | null>(null);

  const loadUsers = useCallback(async () => {
    try {
      setLoading(true);
      const res = await getManagedUsers();
      setUsers(res.data ?? []);
    } catch (error) {
      console.error(error);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadUsers();
  }, [loadUsers]);

  const filteredData = useMemo(
    () =>
      users.filter((u) => {
        const matchSearch = u.user_name.toLowerCase().includes(search.toLowerCase());
        const matchStatus = filterStatus ? getUserState(u) === filterStatus : true;
        return matchSearch && matchStatus;
      }),
    [users, search, filterStatus],
  );

  const handleToggleStatus = useCallback(
    async (u: ManagedUser) => {
      const aktifkan = getUserState(u) === "NONAKTIF";

      const confirm = await Swal.fire({
        title: aktifkan ? "Aktifkan user?" : "Nonaktifkan user?",
        text: aktifkan
          ? `${u.user_name} dapat login kembali.`
          : `${u.user_name} tidak dapat login dan sesinya langsung berakhir.`,
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Ya",
        cancelButtonText: "Batal",
      });

      if (!confirm.isConfirmed) return;

      try {
        const result = aktifkan ? await aktifkanUser(u.kd_user) : await nonaktifkanUser(u.kd_user);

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

        await loadUsers();
      } catch (error) {
        Swal.fire({
          icon: "error",
          title: "Gagal",
          text: getErrorMessage(error),
        });
      }
    },
    [loadUsers],
  );

  const columns = useMemo(
    () =>
      userColumns({
        onToggleStatus: handleToggleStatus,
        onBlokir: setBlokirTarget,
        onCabut: setCabutTarget,
        onRiwayat: setRiwayatTarget,
        onEdit: setEditTarget,
        onResetPassword: setResetTarget,
        onPerpanjang: setPerpanjangTarget,
        onPlatform: setPlatformTarget,
      }),
    [handleToggleStatus],
  );

  return (
    <div className="space-y-6">
      {blokirTarget && (
        <ModalBlokirUser
          key={blokirTarget.user_name}
          user={blokirTarget}
          onClose={() => setBlokirTarget(null)}
          onSuccess={loadUsers}
        />
      )}

      {cabutTarget && (
        <ModalCabutBlokir
          key={cabutTarget.user_name}
          user={cabutTarget}
          onClose={() => setCabutTarget(null)}
          onSuccess={loadUsers}
        />
      )}

      {riwayatTarget && (
        <ModalRiwayatBlokir
          key={riwayatTarget.user_name}
          user={riwayatTarget}
          onClose={() => setRiwayatTarget(null)}
        />
      )}

      {showCreate && <ModalCreateUser onClose={() => setShowCreate(false)} onSuccess={loadUsers} />}

      {resetTarget && (
        <ModalResetPassword
          key={resetTarget.user_name}
          user={resetTarget}
          onClose={() => setResetTarget(null)}
          onSuccess={loadUsers}
        />
      )}

      {perpanjangTarget && (
        <ModalPerpanjangAkun
          key={perpanjangTarget.user_name}
          user={perpanjangTarget}
          onClose={() => setPerpanjangTarget(null)}
          onSuccess={loadUsers}
        />
      )}

      {platformTarget && (
        <ModalAksesPlatform
          key={platformTarget.user_name}
          user={platformTarget}
          onClose={() => setPlatformTarget(null)}
          onSuccess={loadUsers}
        />
      )}

      {editTarget && (
        <ModalEditUser
          key={editTarget.user_name}
          user={editTarget}
          onClose={() => setEditTarget(null)}
          onSuccess={loadUsers}
        />
      )}

      <div>
        <h1 className="text-2xl font-bold text-gray-800">Pengaturan User</h1>
        <p className="mt-1 text-sm text-gray-500">
          Tambah user, reset password, nonaktifkan, blokir, dan pantau status user
        </p>
      </div>

      <div className="flex gap-2 border-b border-gray-200">
        {(
          [
            { value: "USER", label: "Daftar User" },
            { value: "PERMINTAAN", label: "Permintaan Akun" },
          ] as const
        ).map((t) => (
          <button
            key={t.value}
            type="button"
            onClick={() => setTab(t.value)}
            className={`-mb-px inline-flex items-center gap-2 border-b-2 px-4 py-2 text-sm
            font-medium transition ${
              tab === t.value
                ? "border-blue-500 text-blue-600"
                : "border-transparent text-gray-500 hover:text-gray-700"
            }`}
          >
            {t.label}
            {t.value === "PERMINTAAN" && jumlahMenunggu > 0 && (
              <span
                className="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-semibold
                  text-yellow-800"
              >
                {jumlahMenunggu}
              </span>
            )}
          </button>
        ))}
      </div>

      <div className={tab === "PERMINTAAN" ? "" : "hidden"}>
        <PanelPermintaanAkun onChanged={loadUsers} onJumlahMenunggu={setJumlahMenunggu} />
      </div>

      <div className={tab === "USER" ? "space-y-6" : "hidden"}>
        <Toolbar
          search={search}
          setSearch={setSearch}
          totalData={filteredData.length}
          loading={loading}
          onRefresh={loadUsers}
        >
          <button
            type="button"
            onClick={() => setShowCreate(true)}
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-4 py-2 text-sm
              font-medium text-white transition hover:bg-blue-600"
          >
            <Plus size={18} />
            <span>Tambah User</span>
          </button>

          <div className="min-w-[180px]">
            <SearchSelect
              id="filter-status-user"
              options={STATUS_OPTIONS}
              value={filterStatus}
              onChange={(v) => setFilterStatus(v as "" | UserState)}
              placeholder="Semua Status"
            />
          </div>
        </Toolbar>

        <DataTable
          columns={columns}
          data={filteredData}
          loading={loading}
          title="Daftar User"
          description="Kelola status akun user"
        />
      </div>
    </div>
  );
}
