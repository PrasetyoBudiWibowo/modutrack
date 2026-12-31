import axios from "axios";

const api = axios.create({
  baseURL: "http://10.0.2.2:8000/api",
  headers: {
    "X-Platform": "android",
  },
  withCredentials: true,
});

export default api;