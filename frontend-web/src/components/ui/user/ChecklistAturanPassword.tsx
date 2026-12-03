"use client";

import { Check, Circle } from "lucide-react";
import { getAturanPassword } from "@/src/lib/aturanPassword";

interface Props {
  password: string;
  userName?: string;
}

export default function ChecklistAturanPassword({
  password,
  userName = "",
}: Props) {
  const aturan = getAturanPassword(password, userName);

  return (
    <ul className="mt-2 space-y-1 rounded-lg bg-gray-50 px-3 py-2">
      {aturan.map((a) => (
        <li
          key={a.label}
          className={`flex items-center gap-2 text-xs transition ${
            a.terpenuhi ? "text-green-600" : "text-gray-500"
          }`}>
          {a.terpenuhi ? <Check size={14} /> : <Circle size={14} />}
          {a.label}
        </li>
      ))}
    </ul>
  );
}
