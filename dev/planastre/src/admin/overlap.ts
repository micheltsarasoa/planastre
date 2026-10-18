// Chevauchement de deux affectations (même personne, même TMA). Pur, sans base.
// Dates « YYYY-MM-DD » (ordre lexicographique = ordre chronologique), bornes incluses,
// fin nulle = sans fin.
export interface Span {
  start: string;
  end: string | null;
}

export function overlaps(a: Span, b: Span): boolean {
  return (
    (b.end === null || a.start <= b.end) && (a.end === null || b.start <= a.end)
  );
}

/** Première affectation de `existing` qui chevauche `candidate`, en ignorant `selfId` (mise à jour). */
export function findOverlap<T extends Span & { id: number }>(
  existing: T[],
  candidate: Span,
  selfId?: number,
): T | undefined {
  return existing.find((e) => e.id !== selfId && overlaps(e, candidate));
}
