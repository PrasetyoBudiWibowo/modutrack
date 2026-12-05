# 🚀 Modutrack

Aplikasi fullstack yang dibangun dengan **Laravel 11 (API)**, **Next.js (Web)**, dan **React Native (Mobile)**.

---

# 📌 Gambaran Umum

Modutrack adalah sistem fullstack untuk mengelola user, module, data master HRD, dan pelacakan aktivitas di platform web dan mobile.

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

- Laravel 11
- PHP 8.2+
- PostgreSQL
- Laravel Sanctum
- PhpSpreadsheet (import dan export Excel)
- DomPDF (export PDF)

## 🌐 Frontend Web

- Next.js
- React
- TypeScript
- Tailwind CSS
- Axios
- Zustand
- SweetAlert2
- Lucide React

## 📱 Frontend Mobile

- React Native
- Expo
- Expo Router
- Axios

---

# 🔐 Alur Autentikasi

Autentikasi memakai:

- Token Laravel Sanctum
- Route API yang diproteksi
- Pengecekan sesi otomatis
- Logout otomatis saat sesi berakhir
- Satu login aktif per user (login baru menghapus token lama)
- Tidak ada register publik, user baru dibuat oleh admin

---

# 🛡️ Keamanan

Keamanan dibangun bertahap. Aturannya bisa diubah Super Admin lewat menu **Keamanan**, langsung berlaku tanpa restart.

## 🔑 Proteksi Login

- Login dikunci setelah terlalu banyak gagal (per akun dan IP)
- Akun dikunci dari semua IP bila gagal login datang dari banyak IP berbeda
- Akun di-suspend otomatis setelah beberapa kali dikunci (Super Admin tidak pernah di-suspend)
- Pesan error sama untuk user name salah dan password salah
- Password yang benar tetap ditolak selama akun terkunci
- Setiap percobaan login disimpan di `tbl_percobaan_login`

## ⏱️ Sesi

- Logout otomatis saat tidak ada aktivitas (batas user dan Super Admin dipisah)
- Umur maksimal sesi, walaupun user masih aktif
- Token yang kedaluwarsa dihapus otomatis

## 🔒 Password

- Admin membuat user, password bisa acak atau diketik admin
- Password sementara hanya ditampilkan sekali
- User wajib ganti password saat login pertama (bisa diatur)
- Reset password oleh admin: sesi lama diakhiri dan kunci login dibuka
- Aturan password bisa diatur: minimal karakter, huruf besar dan kecil, angka, karakter khusus
- Password tidak boleh sama dengan atau mengandung user name
- Riwayat password: user tidak boleh memakai ulang N password terakhir
- Riwayat lama dihapus otomatis agar tabel tidak membengkak
- Kadaluarsa password: user wajib ganti setelah N hari
- Aturan dicek server, form di browser hanya membantu user
- Reset darurat password Super Admin lewat server (perintah artisan)

## 🧾 Audit

- Setiap perubahan pengaturan keamanan disimpan beserta siapa, kapan, dan perangkatnya
- Tabel baru memakai kolom audit `tgl_input`, `waktu_input`, `user_input` dan kolom perangkat

## ⚙️ Pengaturan Keamanan (menu Keamanan)

| Kelompok | Pengaturan |
| --- | --- |
| Login | maksimal gagal login, lama kunci, jumlah IP berbeda, jumlah kunci sebelum suspend, lama suspend |
| Sesi | batas tidak aktif user, batas tidak aktif Super Admin, umur maksimal sesi |
| Password | minimal karakter, huruf besar dan kecil, angka, karakter khusus, batas pemakaian ulang, jumlah riwayat disimpan, masa berlaku (hari), wajib ganti saat login pertama |

Fitur lain di menu ini:

- Riwayat perubahan setiap pengaturan
- Hitung ulang tanggal kadaluarsa password untuk semua user

---

# 🔥 Fitur Saat Ini

## ✅ Selesai

### Backend API

- Login, Check Session, Logout
- Ganti Password
- Autentikasi user dengan Sanctum
- Batas sesi tidak aktif dan umur maksimal sesi
- Kunci login dan suspend otomatis
- Buat User dan Reset Password oleh admin
- Aturan, riwayat, dan kadaluarsa password
- API Pengaturan Keamanan beserta riwayat perubahan
- Manajemen Module, Menu, dan Hak Akses
- Data master Perusahaan, Tipe Perusahaan, Divisi, Departemen
- Import (preview Excel lalu commit) dan Export (Excel dan PDF) untuk Divisi dan Departemen
- Data master tidak pernah dihapus, hanya diubah menjadi aktif atau tidak aktif

### Frontend Web

- Halaman Login
- Halaman Ganti Password (juga dipakai saat user wajib ganti password)
- Layout Dashboard, Sidebar, Navbar
- Proteksi route dan redirect otomatis ke login
- Pengecekan sesi dan logout otomatis
- Management: Module, Menu, User, Hak Akses, Keamanan
- HRD: Perusahaan, Divisi, Departemen
- Service API modular

## 🚧 Berikutnya

- Penjaga halaman admin
- Pembersihan data percobaan login lama
- 2FA untuk Super Admin
- Log akses data
- Desain akses per perusahaan
- Jabatan

---

# 🔧 Setup Backend (Laravel)

```bash
cd backend
```

Install dependency:

```bash
composer install
```

Salin env:

```bash
cp .env.example .env
```

Generate key:

```bash
php artisan key:generate
```

Jalankan migration:

```bash
php artisan migrate
```

Jalankan seeder pengaturan keamanan:

```bash
php artisan db:seed --class=PengaturanKeamananSeeder
```

Buat Super Admin pertama (password ditanyakan di terminal, maksimal 2 Super Admin):

```bash
php artisan user:buat-super-admin "NAMA"
```

Jalankan server:

```bash
php artisan serve
```

URL backend bawaan:

```
http://localhost:8000
```

Reset darurat password Super Admin (hanya dari server):

```bash
php artisan user:reset-password-super-admin "NAMA"
```

---

# 🌐 Setup Frontend Web (Next.js)

```bash
cd frontend-web
```

Install dependency:

```bash
npm install
```

Jalankan development server:

```bash
npm run dev
```

URL frontend:

```
http://localhost:3000
```

---

# 📱 Setup Frontend Mobile (Expo)

```bash
cd frontend-mobile
```

Install dependency:

```bash
npm install
```

Jalankan Expo:

```bash
npm start
```

Jalankan Android Emulator:

```
Tekan "a"
```

---

# ⚠️ Catatan Penting

## URL API di Android Emulator

Jika memakai Android Emulator:

```
http://10.0.2.2:8000
```

karena Android Emulator tidak bisa mengakses localhost.

## 🔒 Batas Waktu Sesi

- Logout otomatis saat tidak ada aktivitas, batasnya diatur di menu Keamanan
- Token dihapus dari `personal_access_tokens`
- Super Admin punya batas tidak aktif sendiri
- Sesi juga berakhir setelah umur maksimal sesi tercapai

## 🔑 Aturan Ganti Password

- Aturan dibaca dari server, jadi daftar centang di form selalu mengikuti pengaturan
- Aturan baru hanya berlaku untuk password baru, password lama tidak diperiksa ulang
- Minimal karakter 8 sampai 64

---

# 🧠 Catatan Pengembangan

Proyek ini mengikuti:

- Clean architecture
- Service yang bisa dipakai ulang
- Implementasi bertahap, langkah demi langkah
- Tidak over-engineering
- Struktur frontend modular
- File terpisah per fitur (service, controller, dan TS service sendiri)
- Input teks disimpan huruf besar (kecuali email, website, URL, password)
- Semua pilihan memakai SearchSelect
- Create dan edit memakai modal terpisah
- Server selalu menjadi penjaga akhir, frontend hanya membantu user

---

# 📸 Preview

Segera hadir...

---

# 👨‍💻 Author

Prasetyo Budi Wibowo