export const formatRibuan = (
  nilai: string | number | null | undefined,
): string => {
  if (nilai === null || nilai === undefined || nilai === "") return "";

  return String(nilai).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
};
