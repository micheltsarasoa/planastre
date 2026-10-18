// Modèle de la grille de planning (vue A). Pur : reçoit des données déjà chargées.
// La couverture vient UNIQUEMENT de `couverture()` (CLAUDE.md, règle 1). Les cases « personne »
// ne montrent que des absences déjà masquées par la couche d'accès (AbsenceView).
import {
  absentKey,
  couverture,
  type Period,
  type Snapshot,
} from "../coverage/coverage.ts";
import type { AbsenceView } from "../db/absences.ts";
import type { AbsenceType } from "../db/schema.ts";
import { isWeekend, type IsoDate } from "../lib/dates.ts";

export const PERIODS: Period[] = ["MORNING", "AFTERNOON"];

export type ClosedReason = "weekend" | "holiday" | "closure";

export type CoverageCell =
  | { state: "closed"; reason: ClosedReason }
  | { state: "gap" | "watch" | "ok"; count: number; names: string[] };

export type PersonCell =
  | { kind: "closed" }
  | { kind: "free" }
  | { kind: "absent" }
  | { kind: "detail"; type: AbsenceType; comment: string | null };

export interface PersonRow {
  userId: number;
  name: string;
  level: number | null;
  active: boolean;
  /** Deux cases par jour, dans l'ordre : matin puis après-midi. */
  cells: PersonCell[];
}

export interface Group {
  tmaId: number | null;
  name: string;
  /** Null pour le groupe « Sans affectation » (pas de TMA, donc pas de couverture). */
  coverage: CoverageCell[] | null;
  gaps: number;
  watches: number;
  people: PersonRow[];
}

const collator = new Intl.Collator("fr", { sensitivity: "base" });

/** TMA où `userId` est affecté pendant la fenêtre chargée (vue « Équipe »). */
export function teamTmaIds(snapshot: Snapshot, userId: number): number[] {
  return [
    ...new Set(
      snapshot.assignments
        .filter((a) => a.userId === userId)
        .map((a) => a.tmaId),
    ),
  ];
}

export function buildPlanning(input: {
  snapshot: Snapshot;
  absences: AbsenceView[];
  days: IsoDate[];
  /** Null = toutes les TMA (vue « Domaine »). */
  tmaIds: number[] | null;
  /** Personnes sans affectation dans la fenêtre : affichées en fin de grille (« Domaine »). */
  unassigned: { userId: number; name: string }[];
}): Group[] {
  const { snapshot, days } = input;
  const byKey = new Map(
    input.absences.map((a) => [absentKey(a.userId, a.date, a.period), a]),
  );

  const absenceCell = (
    userId: number,
    date: IsoDate,
    p: Period,
  ): PersonCell => {
    const a = byKey.get(absentKey(userId, date, p));
    if (!a) return { kind: "free" };
    return a.reveal
      ? { kind: "detail", type: a.type, comment: a.comment }
      : { kind: "absent" };
  };

  const groups: Group[] = [];
  for (const tma of snapshot.tmas) {
    if (input.tmaIds && !input.tmaIds.includes(tma.id)) continue;

    const coverage: CoverageCell[] = [];
    for (const date of days) {
      for (const p of PERIODS) {
        const c = couverture(snapshot, date, p, tma.id);
        if (!c.open) coverage.push({ state: "closed", reason: c.reason });
        else {
          const n = c.available.length;
          coverage.push({
            state: n === 0 ? "gap" : n === 1 ? "watch" : "ok",
            count: n,
            names: c.available.map((m) => m.name),
          });
        }
      }
    }

    // Une ligne par personne, au niveau le plus haut si elle est affectée deux fois.
    const members = new Map<number, PersonRow>();
    for (const a of snapshot.assignments) {
      if (a.tmaId !== tma.id) continue;
      const known = members.get(a.userId);
      if (known && (known.level ?? Infinity) <= a.level) continue;
      members.set(a.userId, {
        userId: a.userId,
        name: a.name,
        level: a.level,
        active: a.active,
        cells: [],
      });
    }
    const people = [...members.values()].sort(
      (a, b) => a.level! - b.level! || collator.compare(a.name, b.name),
    );
    for (const person of people) {
      days.forEach((date, di) => {
        PERIODS.forEach((p, pi) => {
          const cov = coverage[di * 2 + pi]!;
          person.cells.push(
            cov.state === "closed"
              ? { kind: "closed" }
              : absenceCell(person.userId, date, p),
          );
        });
      });
    }

    groups.push({
      tmaId: tma.id,
      name: tma.name,
      coverage,
      gaps: coverage.filter((c) => c.state === "gap").length,
      watches: coverage.filter((c) => c.state === "watch").length,
      people,
    });
  }

  if (input.tmaIds === null && input.unassigned.length > 0) {
    groups.push({
      tmaId: null,
      name: "Sans affectation",
      coverage: null,
      gaps: 0,
      watches: 0,
      people: [...input.unassigned]
        .sort((a, b) => collator.compare(a.name, b.name))
        .map((u) => ({
          userId: u.userId,
          name: u.name,
          level: null,
          active: true,
          cells: days.flatMap((date) =>
            PERIODS.map((p): PersonCell =>
              isWeekend(date) || snapshot.holidays.has(date)
                ? { kind: "closed" }
                : absenceCell(u.userId, date, p),
            ),
          ),
        })),
    });
  }
  return groups;
}
