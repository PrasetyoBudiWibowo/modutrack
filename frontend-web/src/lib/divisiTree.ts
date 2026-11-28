import type { Divisi } from "@/service/hrd/divisiService";

export const descendantIds = (list: Divisi[], kd: string): string[] =>
  list
    .filter((d) => d.kd_induk === kd)
    .flatMap((c) => [c.kd_divisi, ...descendantIds(list, c.kd_divisi)]);

export type FlatNode = { item: Divisi; level: number };

export const flattenTree = (
  list: Divisi[],
  parent: string | null = null,
  level = 0,
): FlatNode[] =>
  list
    .filter((d) => d.kd_induk === parent)
    .sort((a, b) => a.nama_divisi.localeCompare(b.nama_divisi))
    .flatMap((d) => [
      { item: d, level },
      ...flattenTree(list, d.kd_divisi, level + 1),
    ]);

export const labelPohon = (node: FlatNode): string =>
  `${"\u00A0\u00A0".repeat(node.level * 2)}${node.level > 0 ? "└ " : ""}${node.item.nama_divisi} [${node.item.kode}]`;
