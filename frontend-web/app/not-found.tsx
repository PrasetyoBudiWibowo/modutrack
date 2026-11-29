"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowLeft, LayoutDashboard } from "lucide-react";

export default function NotFound() {
  const router = useRouter();

  return (
    <main className="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-100 px-6">
      <style>{`
        @keyframes nf-float { 0%,100% { transform: translateY(0) } 50% { transform: translateY(-14px) } }
        @keyframes nf-orbit { from { transform: rotate(0deg) } to { transform: rotate(360deg) } }
        @keyframes nf-pulse { 0% { transform: scale(.7); opacity: .55 } 100% { transform: scale(1.6); opacity: 0 } }
        @keyframes nf-drift { 0%,100% { transform: translate(0,0) } 50% { transform: translate(18px,-22px) } }
        @keyframes nf-fade { from { opacity: 0; transform: translateY(16px) } to { opacity: 1; transform: translateY(0) } }
        @keyframes nf-shadow { 0%,100% { transform: scaleX(1); opacity: .25 } 50% { transform: scaleX(.75); opacity: .12 } }
        .nf-float { animation: nf-float 3.6s ease-in-out infinite }
        .nf-orbit { animation: nf-orbit 6s linear infinite }
        .nf-pulse { animation: nf-pulse 2.4s ease-out infinite }
        .nf-pulse-2 { animation: nf-pulse 2.4s ease-out 1.2s infinite }
        .nf-drift { animation: nf-drift 7s ease-in-out infinite }
        .nf-shadow { animation: nf-shadow 3.6s ease-in-out infinite }
        .nf-fade { opacity: 0; animation: nf-fade .7s ease-out forwards }
        @media (prefers-reduced-motion: reduce) {
          .nf-float, .nf-orbit, .nf-pulse, .nf-pulse-2, .nf-drift, .nf-shadow, .nf-fade { animation: none; opacity: 1 }
        }
      `}</style>

      {/* hiasan latar */}
      <div className="nf-drift pointer-events-none absolute -left-24 -top-24 h-80 w-80 rounded-full bg-blue-200/50 blur-3xl" />
      <div
        className="nf-drift pointer-events-none absolute -bottom-32 -right-24 h-96 w-96 rounded-full bg-indigo-200/60 blur-3xl"
        style={{ animationDelay: "-3s" }}
      />

      <div className="relative z-10 flex max-w-xl flex-col items-center text-center">
        {/* 4 0 4 */}
        <div className="nf-float flex items-center gap-2 select-none sm:gap-4">
          <span className="text-[7rem] font-black leading-none text-blue-500 sm:text-[10rem]">
            4
          </span>

          <div className="relative flex h-28 w-28 items-center justify-center sm:h-40 sm:w-40">
            <span className="nf-pulse absolute inset-0 rounded-full border-4 border-blue-400" />
            <span className="nf-pulse-2 absolute inset-0 rounded-full border-4 border-indigo-400" />

            <div className="relative flex h-full w-full items-center justify-center rounded-full border-8 border-blue-500 bg-white shadow-lg">
              <div className="nf-orbit absolute inset-0">
                <span className="absolute left-1/2 top-0 h-5 w-5 -translate-x-1/2 -translate-y-1/2 rounded-md bg-amber-400 shadow" />
              </div>
              <svg
                viewBox="0 0 24 24"
                className="h-10 w-10 text-blue-500 sm:h-14 sm:w-14"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round">
                <circle cx="11" cy="11" r="7" />
                <path d="m21 21-4.3-4.3" />
              </svg>
            </div>
          </div>

          <span className="text-[7rem] font-black leading-none text-blue-500 sm:text-[10rem]">
            4
          </span>
        </div>

        <div className="nf-shadow mt-2 h-3 w-48 rounded-full bg-slate-400/40 blur-md" />

        <h1
          className="nf-fade mt-8 text-2xl font-bold text-slate-800 sm:text-3xl"
          style={{ animationDelay: ".2s" }}>
          Halaman tidak ditemukan
        </h1>

        <p
          className="nf-fade mt-3 text-slate-500"
          style={{ animationDelay: ".4s" }}>
          Alamat yang Anda tuju tidak ada, sudah dipindahkan, atau Anda belum
          memiliki akses ke halaman ini.
        </p>

        <div
          className="nf-fade mt-8 flex flex-wrap items-center justify-center gap-3"
          style={{ animationDelay: ".6s" }}>
          <button
            onClick={() => router.back()}
            className="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
            <ArrowLeft size={16} />
            Kembali
          </button>

          <Link
            href="/dashboard"
            className="inline-flex items-center gap-2 rounded-xl bg-blue-500 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-blue-600">
            <LayoutDashboard size={16} />
            Ke Dashboard
          </Link>
        </div>
      </div>
    </main>
  );
}
