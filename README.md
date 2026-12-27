# 🚀 Modutrack

Aplikasi fullstack yang dibangun dengan **Laravel 11 (API)**, **Next.js (Web)**, dan **React Native (Mobile)**.

---

# 📌 Gambaran Umum

Modutrack adalah sistem fullstack untuk mengelola user, module, data master, dan **data karyawan (HRD)** di platform web dan mobile.

Proyek ini memakai arsitektur multi-platform:

- 🔧 Backend API: Laravel 11 + Sanctum
- 🌐 Frontend Web: Next.js 16 + TypeScript
- 📱 Frontend Mobile: React Native (Expo)
- 🗄️ Database: PostgreSQL

---

# 🏗️ Struktur Proyek

```bash
modutrack/
├── backend/           # Laravel API
├── frontend-web/      # Next.js Web
├── frontend-mobile/   # React Native Expo
```

---

# ⚙️ Tech Stack

## 🔧 Backend

- Laravel 11, PHP 8.2+
- PostgreSQL (butuh ekstensi `btree_gist`, diaktifkan oleh migration)
- Laravel Sanctum
- PhpSpreadsheet (import dan export Excel)
- DomPDF (export PDF)
- Ekstensi PHP GD (pengolahan foto dan thumbnail berkas)

## 🌐 Frontend Web

- Next.js 16, React 19, TypeScript
- Tailwind CSS 4
- Axios, Zustand
- TanStack Table, Recharts
- react-select, react-day-picker
- SweetAlert2 (konfirmasi), Sonner (toast), Lucide React (ikon)

## 📱 Frontend Mobile

- React Native, Expo, Expo Router, Axios

---

# 🔐 Alur Autentikasi

- Token Laravel Sanctum, route API diproteksi
- Pengecekan sesi otomatis dan logout otomatis saat sesi berakhir
- Satu login aktif per user (login baru menghapus token lama)
- Tidak ada register publik, user baru dibuat oleh admin
- Akses per module dan menu diatur lewat Hak Akses

---

# 🛡️ Keamanan

Aturannya bisa diubah Super Admin lewat menu **Keamanan**, langsung berlaku tanpa restart.

## 🔑 Proteksi Login

- Login dikunci setelah terlalu banyak gagal (per akun dan IP)
- Akun dikunci dari semua IP bila gagal login datang dari banyak IP berbeda
- Akun di-suspend otomatis setelah beberapa kali dikunci (Super Admin tidak pernah di-suspend)
- Pesan error sama untuk user name salah dan password salah
- Setiap percobaan login disimpan di `tbl_percobaan_login`, dan data lama dibersihkan otomatis tiap hari

## ⏱️ Sesi

- Logout otomatis saat tidak ada aktivitas (batas user dan Super Admin dipisah)
- Umur maksimal sesi, walaupun user masih aktif
- Token yang kedaluwarsa dihapus otomatis

## 🔒 Password

- Password sementara hanya ditampilkan sekali, user wajib menggantinya saat login pertama (bisa diatur)
- Reset password oleh admin: sesi lama diakhiri dan kunci login dibuka
- Aturan bisa diatur: minimal karakter, huruf besar dan kecil, angka, karakter khusus
- Password tidak boleh sama dengan atau mengandung user name
- Riwayat password dan kadaluarsa password
- Reset darurat password Super Admin lewat server (perintah artisan)

## 🧾 Audit

- Setiap perubahan pengaturan keamanan disimpan beserta siapa, kapan, dan perangkatnya
- Tabel baru memakai kolom audit `tgl_input`, `waktu_input`, `user_input` dan kolom perangkat

---

# 🔥 Fitur Saat Ini

## ✅ Management dan Master

- Login, sesi, ganti password, dan pengaturan keamanan (lihat di atas)
- Module, Menu, User, dan Hak Akses
- Wilayah: Provinsi, Kota/Kabupaten, Kecamatan, Kelurahan
- Dashboard HRD

## ✅ Struktur Organisasi

- Tipe Perusahaan, Perusahaan, Divisi, Departemen, Level Jabatan, Jabatan
- Import Excel (preview lalu commit): Divisi, Departemen, Jabatan, Level Jabatan
- Export Excel dan PDF: Divisi, Departemen, Jabatan
- Jabatan punya induk, dipakai untuk mengusulkan atasan langsung
- Setiap perubahan dicatat di tabel riwayat masing-masing

## ✅ Data Karyawan (HRD)

**Master Karyawan**
- Daftar karyawan dengan pencarian dan filter, status kerja ikut tampil
- **Draft karyawan**: wizard 9 langkah (data umum, profil dan identitas, alamat, keluarga, rekening, pendidikan dan pengalaman, kontrak dan penempatan, berkas, tinjau). Draft tersimpan otomatis dan dibersihkan otomatis bila lama tidak disentuh
- **Import dari Excel** (preview lalu commit)

**Halaman detail karyawan** (6 tab)
- **Ringkasan** dan **Profil** (identitas, alamat, keluarga, rekening, pendidikan, pengalaman)
- **Kontrak**: kontrak baru, perpanjang, angkat tetap, akhiri, dan batalkan, dengan unggah PDF. Status kerja ikut ditampilkan
- **Penempatan**:
  - **Mutasi** dalam satu perusahaan, permanen atau sementara (kembali otomatis ke penempatan semula)
  - **Penempatan tambahan** (rangkap tugas), akhiri, dan batalkan
  - Unggah SK penempatan (PDF)
  - **Atasan langsung**: tetapkan dari usulan struktur jabatan atau cari manual, akhiri, dan batalkan
  - Semua mutasi tetap tercatat sebagai riwayat, walaupun sudah dibatalkan
- **Berkas**: PDF dan foto, versi berkas, thumbnail, kategori dengan batas ukuran, dan foto profil
- **Riwayat perubahan**: catatan siapa mengubah apa dan kapan

**Status kerja**
- Ubah status kerja (Aktif, Cuti panjang, Skorsing), dengan tanggal selesai opsional dan kembali Aktif otomatis
- **Karyawan keluar**: menutup penempatan, atasan, dan kontrak, serta menonaktifkan akun login. Ada peringatan hukum bila kontrak waktu tertentu diputus sebelum waktunya
- Batalkan status terakhir, aktifkan kembali

**Pengaturan HRD** disimpan di tabel `pengaturan_hrd` (jam dan status sinkronisasi harian, masa simpan draft, masa simpan arsip berkas). Belum ada halaman untuk mengubahnya, jadi saat ini diubah lewat database.

## ✅ Mobile

Baru kerangka awal: halaman login dan halaman beranda. Belum ada fitur HRD di mobile.

---

# 🧠 Aturan Penting Data Karyawan

- **Data tidak pernah dihapus.** Kesalahan input dibatalkan (`dibatalkan = YA` beserta alasan), tidak dihapus
- **Periode tidak boleh tumpang tindih.** Kontrak, status kerja, dan penempatan utama dijaga oleh *exclusion constraint* PostgreSQL, bukan hanya oleh kode
- **Urutan batalkan:** batalkan baris sekarang dulu, baru buka kembali baris sebelumnya. Kalau terbalik, constraint menolak (kode `23P01`)
- **Salinan di `master_karyawan`** (jabatan, perusahaan, status kerja, atasan) disalin dari riwayat oleh tugas `karyawan:sinkron`, jadi riwayatlah sumber kebenarannya
- **Semua teks yang diketik disimpan huruf besar** (kecuali email, website, URL, password)
- **Server adalah penjaga akhir.** Validasi di browser hanya membantu user

---

# 🔧 Setup Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi PostgreSQL di `.env` (contoh bawaan masih `sqlite`, ganti):

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=modutrack
DB_USERNAME=postgres
DB_PASSWORD=
```

Lalu jalankan migration:

```bash
php artisan migrate
```

> Migration mengaktifkan ekstensi `btree_gist`. User database perlu hak untuk membuat ekstensi.

Seeder keamanan dan HRD (jalankan sekali, aman diulang):

> Jangan jalankan `php artisan db:seed` tanpa `--class`: `DatabaseSeeder` masih bawaan Laravel dan tidak dipakai.

```bash
php artisan db:seed --class=PengaturanKeamananSeeder

# data awal untuk riwayat tiap master (wajib sebelum memakai fitur terkait)
php artisan db:seed --class=JenisRiwayatPerusahaanSeeder
php artisan db:seed --class=JenisRiwayatDivisiSeeder
php artisan db:seed --class=JenisRiwayatDepartemenSeeder
php artisan db:seed --class=JenisRiwayatJabatanSeeder

# referensi karyawan: jenis kontrak, jenis penempatan, alasan keluar,
# kategori berkas, hubungan keluarga, jenjang pendidikan, bank,
# jenis riwayat karyawan, pengaturan HRD
php artisan db:seed --class=KaryawanSeeder

php artisan db:seed --class=PekerjaanSeeder
```

Buat Super Admin pertama (password ditanyakan di terminal, maksimal 2 Super Admin):

```bash
php artisan user:buat-super-admin "NAMA"
```

Jalankan server:

```bash
php artisan serve
```

URL backend bawaan: `http://localhost:8000`

### 🗺️ Data Wilayah

Tidak ada seeder untuk wilayah. Setelah login sebagai Super Admin, isi lewat fitur sinkronisasi di halaman Provinsi, Kota/Kabupaten, Kecamatan, lalu Kelurahan (berurutan). Lakukan ini sebelum mengisi alamat karyawan.

## ⏰ Tugas Terjadwal

Tugas berikut berjalan lewat scheduler Laravel:

| Perintah | Jadwal | Fungsi |
| --- | --- | --- |
| `login:bersihkan-percobaan` | harian 02:00 | Membersihkan percobaan login lama |
| `karyawan:sinkron` | sesuai pengaturan HRD | Menyalin keadaan karyawan hari ini ke `master_karyawan` dan menonaktifkan akun karyawan yang sudah keluar |
| `karyawan:bersihkan-draft` | harian 01:30 | Mengosongkan draft karyawan yang lama tidak disentuh |

Selama development jalankan scheduler dengan:

```bash
php artisan schedule:work
```

Di server, pasang cron `* * * * * php artisan schedule:run`.

Perintah bantu lain:

```bash
php artisan karyawan:sinkron          # sinkron manual
php artisan karyawan:periksa-selisih  # periksa salinan vs riwayat (tidak mengubah data)
php artisan user:reset-password-super-admin "NAMA"   # darurat, hanya dari server
```

## 📁 Berkas Karyawan

- File disimpan di `storage/app/private` (tidak bisa diakses langsung dari web, jangan di-commit)
- Pastikan ekstensi **GD** aktif
- Batas unggah PHP (`upload_max_filesize` dan `post_max_size`) harus lebih besar dari batas berkas di HRD (mis. 40M)

---

# 🌐 Setup Frontend Web (Next.js)

```bash
cd frontend-web
npm install
npm run dev
```

URL frontend: `http://localhost:3000`

Aturan frontend:
- Halaman HRD berada di `app/dashboard/(module)/[module]/(hrd)`, logikanya di `src/features/hrd`
- Service API terpisah per fitur di `service/hrd`
- Setiap isian teks dibuat huruf besar di sisi klien, dan diperiksa lagi oleh server

---

# 📱 Setup Frontend Mobile (Expo)

```bash
cd frontend-mobile
npm install
npm start
```

Untuk Android Emulator tekan `a`.

---

# ⚠️ Catatan Penting

## URL API di Android Emulator

```
http://10.0.2.2:8000
```

karena Android Emulator tidak bisa mengakses localhost.

## 🔒 Batas Waktu Sesi

- Logout otomatis saat tidak ada aktivitas, batasnya diatur di menu Keamanan
- Super Admin punya batas tidak aktif sendiri
- Sesi juga berakhir setelah umur maksimal sesi tercapai

## 🔑 Aturan Ganti Password

- Aturan dibaca dari server, jadi daftar centang di form selalu mengikuti pengaturan
- Aturan baru hanya berlaku untuk password baru

---

# 🚧 Berikutnya

**Modul Karyawan**
- Form **Pindah perusahaan** (backend sudah ada)
- Laporan mutasi dan riwayat penempatan
- Pembersihan dan pengarsipan berkas karyawan yang sudah keluar (`berkas:bersihkan`), beserta halaman pengaturan HRD
- Master perguruan tinggi
- Pengujian otomatis (PHPUnit) dengan database terpisah

**Modul lain**
- **Pengajuan Cuti** (jenis cuti, saldo, persetujuan atasan dan HRD), menu Waktu Kerja
- Kalender Waktu Kerja, lalu absensi
- Penggajian (menu sudah disiapkan, fiturnya belum dibuat)

**Keamanan**
- Penjaga halaman admin
- 2FA untuk Super Admin
- Log akses data (tabel sudah ada)
- Desain akses per perusahaan

---

# 🧠 Catatan Pengembangan

- Clean architecture dan service yang bisa dipakai ulang
- Implementasi bertahap, tidak over-engineering
- Struktur frontend modular, file terpisah per fitur (service, controller, dan TS service sendiri)
- Semua pilihan memakai SearchSelect atau select bawaan sesuai konteks
- Create dan edit memakai modal terpisah
- Data master tidak pernah dihapus, hanya diubah menjadi aktif atau tidak aktif

---

# 📸 Preview

Segera hadir...

---

# 👨‍💻 Author

Prasetyo Budi Wibowo