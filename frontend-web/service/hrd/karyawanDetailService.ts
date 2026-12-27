import api from "@/service/api";
import type { StatusKerja } from "./karyawanService";

type Balasan<T> = { status: boolean; message: string; data: T };

export type YaTidak = "YA" | "TIDAK";
export type StatusTampil = "BERJALAN" | "AKAN_DATANG" | "BERAKHIR" | "DIBATALKAN";

export type DetailUmum = {
  kd_karyawan: string;
  nomor_induk: string;
  nama_lengkap: string;
  nama_panggilan: string | null;
  gelar_depan: string | null;
  gelar_belakang: string | null;
  no_hp: string | null;
  keterangan: string | null;
  status_kerja: StatusKerja | null;
  tgl_masuk_pertama: string | null;
  tgl_mulai_kontrak: string | null;
  tgl_akhir_kontrak: string | null;
  perusahaan: string | null;
  divisi: string | null;
  departemen: string | null;
  jabatan: string | null;
  atasan: string | null;
  jenis_kontrak: string | null;
  punya_akun: boolean;
  tgl_sinkron_terakhir: string | null;
};

export type ProfilKaryawan = {
  jenis_kelamin: "L" | "P" | null;
  tempat_lahir: string | null;
  tgl_lahir: string | null;
  agama: string | null;
  status_pernikahan: string | null;
  golongan_darah: string | null;
  kewarganegaraan: string | null;
  email_pribadi: string | null;
};

export type DetailKaryawan = { umum: DetailUmum; profil: ProfilKaryawan | null };

export type IdentitasKaryawan = {
  no_ktp: string | null;
  no_kk: string | null;
  no_npwp: string | null;
  no_bpjs_kesehatan: string | null;
  no_bpjs_ketenagakerjaan: string | null;
  no_paspor: string | null;
  masa_berlaku_paspor: string | null;
};

export type AlamatBaris = {
  kd_alamat: string;
  jenis: string;
  alamat: string;
  rt: string | null;
  rw: string | null;
  kode_pos: string | null;
  kd_provinsi: string | null;
  kd_kabupaten_kota: string | null;
  kd_kecamatan: string | null;
  mode_desa: "PILIH" | "MANUAL" | null;
  kd_village: string | null;
  nama_desa_manual: string | null;
  provinsi_nama: string | null;
  kabupaten_kota_nama: string | null;
  kecamatan_nama: string | null;
  desa_nama: string | null;
};

export type KeluargaBaris = {
  kd_keluarga: string;
  kd_hubungan: string;
  kd_pekerjaan: string | null;
  kd_karyawan_terkait: string | null;
  nama: string;
  jenis_kelamin: "L" | "P" | null;
  tempat_lahir: string | null;
  tgl_lahir: string | null;
  no_hp: string | null;
  tanggungan: YaTidak | null;
  kontak_darurat: YaTidak | null;
  hubungan_nama: string | null;
  pekerjaan_nama: string | null;
  karyawan_terkait_nama: string | null;
};

export type RekeningBaris = {
  kd_rekening: string;
  kd_bank: string;
  bank_nama: string | null;
  no_rekening_samar: string;
  atas_nama: string;
  cabang_bank: string | null;
  utama: YaTidak | null;
};

export type PendidikanBaris = {
  kd_pendidikan: string;
  kd_jenjang: string;
  jenjang_nama: string | null;
  nama_institusi: string;
  jurusan: string | null;
  tahun_masuk: number | string | null;
  tahun_lulus: number | string | null;
  nilai_akhir: string | null;
  no_ijazah: string | null;
};

export type PengalamanBaris = {
  kd_pengalaman: string;
  nama_perusahaan: string;
  jabatan: string | null;
  tgl_mulai: string | null;
  tgl_selesai: string | null;
  alasan_keluar: string | null;
  keterangan: string | null;
};

export type KontrakBaris = {
  kd_kontrak: string;
  kd_perusahaan: string;
  kd_jenis_kontrak: string;
  kd_kontrak_sebelumnya: string | null;
  nomor_kontrak: string | null;
  perpanjangan_ke: number | null;
  tgl_mulai: string | null;
  tgl_selesai: string | null;
  tgl_efektif: string;
  tgl_bergabung: string | null;
  sebab_berakhir: string | null;
  alasan_berakhir: string | null;
  keterangan: string | null;
  dibatalkan: YaTidak;
  alasan_batal: string | null;
  perusahaan: { nama: string } | null;
  jenis: { kode: string; nama: string; wajib_tanggal?: YaTidak; wajib_dokumen?: YaTidak } | null;
  jumlah_dokumen?: number;
  status_tampil: StatusTampil;
};

export type PenempatanBaris = {
  kd_penempatan: string;
  sifat: "UTAMA" | "TAMBAHAN";
  nomor_sk: string | null;
  tgl_sk: string | null;
  tgl_mulai: string;
  tgl_selesai: string | null;
  alasan: string | null;
  dibatalkan: YaTidak;
  alasan_batal: string | null;
  perusahaan: { nama: string } | null;
  divisi: { nama_divisi: string } | null;
  departemen: { nama_departemen: string } | null;
  jabatan?: { nama_jabatan: string } | null;
  kd_jabatan: string | null;
  jenis: { kode: string; nama: string } | null;
  status_tampil: StatusTampil;
};

export type AtasanBaris = {
  kd_karyawan_atasan: string;
  sumber: "USULAN_POHON" | "MANUAL";
  tgl_mulai: string;
  tgl_selesai: string | null;
  alasan: string | null;
  dibatalkan: YaTidak;
  atasan: { kd_karyawan: string; nomor_induk: string; nama_lengkap: string } | null;
};

export type StatusKerjaBaris = {
  kd_status_kerja: string;
  status_kerja: StatusKerja;
  tgl_mulai: string;
  tgl_selesai: string | null;
  nomor_surat: string | null;
  catatan: string | null;
  dibatalkan: YaTidak;
  alasan_batal: string | null;
  alasan_keluar: { nama: string } | null;
  status_tampil: StatusTampil;
};

export type BagianRiwayat =
  | "KARYAWAN"
  | "PROFIL"
  | "IDENTITAS"
  | "ALAMAT"
  | "KELUARGA"
  | "REKENING"
  | "PENDIDIKAN"
  | "PENGALAMAN"
  | "DOKUMEN"
  | "KONTRAK"
  | "PENEMPATAN"
  | "ATASAN"
  | "STATUS_KERJA"
  | "AKUN";

export type RiwayatPerubahanBaris = {
  kd_riwayat_karyawan: string;
  bagian: BagianRiwayat;
  jenis: string;
  nilai_lama: Record<string, unknown> | null;
  nilai_baru: Record<string, unknown> | null;
  tgl_berlaku: string | null;
  alasan: string | null;
  user_input: string;
  tgl_input: string;
  waktu_input: string;
};

export type RiwayatPerubahanHalaman = {
  data: RiwayatPerubahanBaris[];
  total: number;
  page: number;
  per_page: number;
  last_page: number;
};

export const getDetailKaryawan = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}`);
  return res.data as Balasan<DetailKaryawan>;
};

export const getIdentitas = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/identitas`);
  return res.data as Balasan<IdentitasKaryawan>;
};

export const getAlamat = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/alamat`);
  return res.data as Balasan<AlamatBaris[]>;
};

export const getKeluarga = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/keluarga`);
  return res.data as Balasan<KeluargaBaris[]>;
};

export const getRekening = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/rekening`);
  return res.data as Balasan<RekeningBaris[]>;
};

export const getPendidikan = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/pendidikan`);
  return res.data as Balasan<PendidikanBaris[]>;
};

export const getPengalaman = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/pengalaman`);
  return res.data as Balasan<PengalamanBaris[]>;
};

export const getRiwayatKontrak = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/kontrak`);
  return res.data as Balasan<KontrakBaris[]>;
};

export const getRiwayatPenempatan = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/penempatan`);
  return res.data as Balasan<PenempatanBaris[]>;
};

export const getRiwayatAtasan = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/atasan`);
  return res.data as Balasan<AtasanBaris[]>;
};

export const getRiwayatStatusKerja = async (kd: string) => {
  const res = await api.get(`/karyawan/${kd}/status-kerja`);
  return res.data as Balasan<StatusKerjaBaris[]>;
};

export const getRiwayatPerubahan = async (
  kd: string,
  opsi: { bagian?: BagianRiwayat | ""; page?: number; per_page?: number },
) => {
  const res = await api.get(`/karyawan/${kd}/riwayat-perubahan`, {
    params: {
      bagian: opsi.bagian || undefined,
      page: opsi.page,
      per_page: opsi.per_page,
    },
  });
  return res.data as Balasan<RiwayatPerubahanHalaman>;
};
