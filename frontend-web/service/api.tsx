import axios from "axios";
import Swal from "sweetalert2";

const api = axios.create({
  baseURL: "http://localhost:8000/api",
  timeout: 60000,
  headers: {
    "Content-Type": "application/json",
  },
  withCredentials: true,
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem("token");
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

const bukaGalatBlob = async (error: unknown) => {
  if (!axios.isAxiosError(error)) return;

  const data: unknown = error.response?.data;

  if (data instanceof Blob && data.type.includes("json")) {
    try {
      error.response!.data = JSON.parse(await data.text());
    } catch {
      // Biarkan apa adanya
    }
  }
};

const PESAN_SESI_BERAKHIR = "Sesi Anda telah berakhir, silakan login kembali";

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    await bukaGalatBlob(error);

    if (axios.isAxiosError(error)) {
      if (error.response?.status === 401) {
        const adaSesi = !!localStorage.getItem("token");

        localStorage.removeItem("token");

        if (window.location.pathname !== "/login") {
          if (adaSesi) {
            const pesan = error.response.data?.message;

            try {
              sessionStorage.setItem(
                "pesan_login",
                pesan && pesan !== "Unauthenticated" ? pesan : PESAN_SESI_BERAKHIR,
              );
            } catch {
              // Penyimpanan tidak tersedia: lanjut tanpa pesan
            }
          }

          window.location.href = "/login";
        }
      }
      if (error.response?.status === 403) {
        // User wajib mengganti password: arahkan ke halaman ganti password
        if (error.response.data?.code === "WAJIB_GANTI_PASSWORD") {
          if (window.location.pathname !== "/ganti-password") {
            window.location.href = "/ganti-password";
          }
          return Promise.reject(error);
        }

        Swal.fire({
          icon: "error",
          title: "Akses ditolak",
          text: error.response.data?.message ?? "Anda tidak memiliki hak akses",
        });
      }
    }
    return Promise.reject(error);
  },
);

export default api;
