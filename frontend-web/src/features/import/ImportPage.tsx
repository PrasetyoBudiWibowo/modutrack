"use client";

import { useEffect } from "react";
import { LoaderCircle } from "lucide-react";
import CardImportDivisi from "@/src/components/ui/import/CardImportDivisi";
import CardImportDepartemen from "@/src/components/ui/import/CardImportDepartemen";
import CardImportLevelJabatan from "@/src/components/ui/import/CardImportLevelJabatan";
import CardImportJabatan from "@/src/components/ui/import/CardImportJabatan";
import CardImportKaryawan from "@/src/components/ui/import/CardImportKaryawan";
import { useMyModuleStore } from "@/src/store/akses/myModuleSlice";

export default function ImportPage() {
  const { isSuperAdmin, loading, fetchMyModules } = useMyModuleStore();

  useEffect(() => {
    fetchMyModules();
  }, [fetchMyModules]);

  if (loading) {
    return (
      <div className="flex items-center justify-center gap-2 py-24 text-gray-500">
        <LoaderCircle size={20} className="animate-spin" />
        <span>Memuat data...</span>
      </div>
    );
  }

  if (!isSuperAdmin) {
    return (
      <div
        className="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-600
          shadow-sm"
      >
        Halaman ini hanya dapat diakses oleh super admin.
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-gray-800">Import Data</h1>
        <p className="mt-1 text-sm text-gray-500">
          Masukkan data awal dari file Excel. Pilih jenis data yang ingin diimport.
        </p>
      </div>

      <div className="grid items-start gap-4 xl:grid-cols-2">
        <CardImportDivisi />
        <CardImportDepartemen />
        <CardImportLevelJabatan />
        <CardImportJabatan />
        <div className="xl:col-span-2">
          <CardImportKaryawan />
        </div>
      </div>
    </div>
  );
}
