export type AturanPassword = {
  label: string;
  terpenuhi: boolean;
};

export const getAturanPassword = (
  password: string,
  userName = "",
): AturanPassword[] => {
  const nama = userName.replace(/\s/g, "").toUpperCase();
  const passwordBesar = password.toUpperCase();

  const mengandungNama =
    nama.length > 0 &&
    (passwordBesar === nama ||
      (nama.length >= 4 && passwordBesar.includes(nama)));

  return [
    { label: "Minimal 8 karakter", terpenuhi: password.length >= 8 },
    { label: "Ada huruf besar (A-Z)", terpenuhi: /[A-Z]/.test(password) },
    { label: "Ada huruf kecil (a-z)", terpenuhi: /[a-z]/.test(password) },
    { label: "Ada angka (0-9)", terpenuhi: /[0-9]/.test(password) },
    {
      label: "Ada karakter khusus (contoh: # @ ! %)",
      terpenuhi: /[^A-Za-z0-9]/.test(password),
    },
    { label: "Tidak mengandung user name", terpenuhi: !mengandungNama },
  ];
};

export const semuaAturanPasswordTerpenuhi = (
  password: string,
  userName = "",
): boolean => getAturanPassword(password, userName).every((a) => a.terpenuhi);
