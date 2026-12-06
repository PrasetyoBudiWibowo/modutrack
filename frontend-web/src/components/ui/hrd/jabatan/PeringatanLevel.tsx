"use client";

import { TriangleAlert } from "lucide-react";

export default function PeringatanLevel({ pesan }: { pesan: string[] }) {
  if (pesan.length === 0) return null;

  return (
    <div className="space-y-1 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
      {pesan.map((p) => (
        <p key={p} className="flex items-start gap-2">
          <TriangleAlert size={16} className="mt-0.5 shrink-0" />
          <span>{p}</span>
        </p>
      ))}
      <p className="pl-6 text-xs text-amber-700">
        Ini hanya peringatan, data tetap bisa disimpan.
      </p>
    </div>
  );
}
