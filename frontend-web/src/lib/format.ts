export const todayLocal = (): string => {
  const d = new Date();
  const p = (n: number) => String(n).padStart(2, "0");
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};

export const formatTanggal = (value: string | null | undefined): string => {
  if (!value) return "-";
  const d = new Date(value.length === 10 ? `${value}T00:00:00` : value);
  return Number.isNaN(d.getTime()) ? value : d.toLocaleDateString("id-ID", { dateStyle: "medium" });
};

export const formatNpwp = (value: string | null | undefined): string => {
  const digit = (value ?? "").replace(/\D/g, "");

  if (digit.length > 15) return digit;

  const grup = [2, 3, 3, 1, 3, 3];
  const pemisah = [".", ".", ".", "-", "."];

  let hasil = "";
  let dari = 0;

  for (let i = 0; i < grup.length && dari < digit.length; i++) {
    if (i > 0) hasil += pemisah[i - 1];
    hasil += digit.slice(dari, dari + grup[i]);
    dari += grup[i];
  }

  return hasil;
};
