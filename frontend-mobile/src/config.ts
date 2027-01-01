// Pengaturan aplikasi. Satu-satunya tempat alamat server ditentukan.
//
// Alamat API dibaca dari variabel EXPO_PUBLIC_API_URL (file .env di folder frontend-mobile,
// atau variabel saat build). Bila tidak diisi, dipakai alamat bawaan emulator Android:
//   10.0.2.2  = komputer host, dilihat dari emulator.
// Contoh .env untuk HP asli lewat kabel USB (setelah `adb reverse tcp:8000 tcp:8000`):
//   EXPO_PUBLIC_API_URL=http://localhost:8000/api
// Production harus HTTPS, mis. https://api.domainanda.com/api
export const API_URL: string =
  process.env.EXPO_PUBLIC_API_URL ?? 'http://10.0.2.2:8000/api';

export const PLATFORM = 'android';
