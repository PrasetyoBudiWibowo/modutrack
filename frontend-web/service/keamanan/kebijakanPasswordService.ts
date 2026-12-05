import api from "@/service/api";

export const getKebijakanPassword = async () => {
  const res = await api.get("/kebijakan-password");
  return res.data;
};
