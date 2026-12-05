export type KebijakanPassword = {
  min_karakter: number;
  maks_karakter: number;
  wajib_huruf_besar_kecil: boolean;
  wajib_angka: boolean;
  wajib_simbol: boolean;
};

export const KEBIJAKAN_PASSWORD_BAWAAN: KebijakanPassword = {
  min_karakter: 8,
  maks_karakter: 72,
  wajib_huruf_besar_kecil: true,
  wajib_angka: true,
  wajib_simbol: true,
};

export type AturanPassword = {
  label: string;
  terpenuhi: boolean;
};

export const getAturanPassword = (
  password: string,
  userName: string,
  kebijakan: KebijakanPassword,
): AturanPassword[] => {
  const nama = userName.replace(/\s/g, "").toUpperCase();
  const passwordBesar = password.toUpperCase();

  const mengandungNama =
    nama.length > 0 &&
    (passwordBesar === nama ||
      (nama.length >= 4 && passwordBesar.includes(nama)));

  const aturan: AturanPassword[] = [
    {
      label: `Minimal ${kebijakan.min_karakter} karakter`,
      terpenuhi: password.length >= kebijakan.min_karakter,
    },
  ];

  if (kebijakan.wajib_huruf_besar_kecil) {
    aturan.push(
      { label: "Ada huruf besar (A-Z)", terpenuhi: /[A-Z]/.test(password) },
      { label: "Ada huruf kecil (a-z)", terpenuhi: /[a-z]/.test(password) },
    );
  }

  if (kebijakan.wajib_angka) {
    aturan.push({
      label: "Ada angka (0-9)",
      terpenuhi: /[0-9]/.test(password),
    });
  }

  if (kebijakan.wajib_simbol) {
    aturan.push({
      label: "Ada karakter khusus (contoh: # @ ! %)",
      terpenuhi: /[^A-Za-z0-9]/.test(password),
    });
  }

  aturan.push({
    label: "Tidak mengandung user name",
    terpenuhi: !mengandungNama,
  });

  return aturan;
};

export const semuaAturanPasswordTerpenuhi = (
  password: string,
  userName: string,
  kebijakan: KebijakanPassword | null,
): boolean => {
  if (!kebijakan) return false;

  return getAturanPassword(password, userName, kebijakan).every(
    (a) => a.terpenuhi,
  );
};
