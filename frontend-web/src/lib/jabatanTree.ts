import type { Jabatan } from "@/service/hrd/jabatanService";

export const descendantIds = (list: Jabatan[], kd: string): string[] =>
  list
    .filter((d) => d.kd_induk === kd)
    .flatMap((c) => [c.kd_jabatan, ...descendantIds(list, c.kd_jabatan)]);

export type FlatNode = { item: Jabatan; level: number };

export const flattenTree = (
  list: Jabatan[],
  parent: string | null = null,
  level = 0,
): FlatNode[] =>
  list
    .filter((d) => d.kd_induk === parent)
    .sort((a, b) => a.nama_jabatan.localeCompare(b.nama_jabatan))
    .flatMap((d) => [
      { item: d, level },
      ...flattenTree(list, d.kd_jabatan, level + 1),
    ]);

export const labelPohon = (node: FlatNode): string =>
  `${"  ".repeat(node.level * 2)}${node.level > 0 ? "└ " : ""}${node.item.nama_jabatan} [${node.item.kode}]${node.item.nama_level ? ` · ${node.item.nama_level}` : ""}`;

export const rantaiAtasan = (list: Jabatan[], kd: string): Jabatan[] => {
  const hasil: Jabatan[] = [];
  const terlihat = new Set<string>([kd]);
  let sekarang = list.find((d) => d.kd_jabatan === kd);

  while (sekarang?.kd_induk && !terlihat.has(sekarang.kd_induk)) {
    const atasan = list.find((d) => d.kd_jabatan === sekarang!.kd_induk);
    if (!atasan) break;

    terlihat.add(atasan.kd_jabatan);
    hasil.unshift(atasan);
    sekarang = atasan;
  }

  return hasil;
};

export type InfoLevel = { nama: string | null; urutan: number | null };

export const peringatanLevelAtasan = (
  jabatan: InfoLevel,
  atasan: InfoLevel | null,
): string | null => {
  if (!atasan || jabatan.urutan === null || atasan.urutan === null) return null;
  if (atasan.urutan <= jabatan.urutan) return null;

  return `Level atasan (${atasan.nama}, ${atasan.urutan}) lebih rendah dari jabatan ini (${jabatan.nama}, ${jabatan.urutan}). Yakin?`;
};

export const peringatanLevelBawahan = (
  jabatan: InfoLevel,
  bawahan: Jabatan[],
): string | null => {
  if (jabatan.urutan === null) return null;

  const lebihTinggi = bawahan.filter(
    (b) => b.urutan_level !== null && b.urutan_level < jabatan.urutan!,
  );

  if (lebihTinggi.length === 0) return null;

  const contoh = lebihTinggi
    .slice(0, 2)
    .map((b) => `${b.nama_jabatan} (${b.nama_level}, ${b.urutan_level})`)
    .join(", ");

  return `${lebihTinggi.length} bawahan langsung punya level lebih tinggi dari jabatan ini (${jabatan.nama}, ${jabatan.urutan}), misalnya ${contoh}. Yakin?`;
};
