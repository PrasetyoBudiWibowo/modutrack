import type { Departemen } from "@/service/hrd/departemenService";

export const descendantIds = (list: Departemen[], kd: string): string[] =>
  list
    .filter((d) => d.kd_induk === kd)
    .flatMap((c) => [c.kd_departemen, ...descendantIds(list, c.kd_departemen)]);

export type FlatNode = { item: Departemen; level: number };

export const flattenTree = (
  list: Departemen[],
  parent: string | null = null,
  level = 0,
): FlatNode[] =>
  list
    .filter((d) => d.kd_induk === parent)
    .sort((a, b) => a.nama_departemen.localeCompare(b.nama_departemen))
    .flatMap((d) => [
      { item: d, level },
      ...flattenTree(list, d.kd_departemen, level + 1),
    ]);

export const labelPohon = (node: FlatNode): string =>
  `${"  ".repeat(node.level * 2)}${node.level > 0 ? "└ " : ""}${node.item.nama_departemen} [${node.item.kode}]`;
