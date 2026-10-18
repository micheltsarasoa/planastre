// Horizon glissant : alertes (trous, « à surveiller ») et astreintes (qui couvre quoi).
// Pur : reçoit un snapshot déjà chargé. Toute la couverture vient de `couverture()`
// (CLAUDE.md, règle 1), rien n'est recalculé ici.
import {
  couverture,
  type Coverage,
  type Member,
  type Period,
  type Snapshot,
} from "../coverage/coverage.ts";
import { addDays, isWeekend, type IsoDate } from "../lib/dates.ts";

export const HORIZON_DAYS = 90;
export const PERIODS: Period[] = ["MORNING", "AFTERNOON"];

/** Les jours lundi-vendredi des `span` jours calendaires à partir de `from` inclus (fériés et fermetures : voir `couverture()`). */
export function weekdays(from: IsoDate, span: number): IsoDate[] {
  return Array.from({ length: span }, (_, i) => addDays(from, i)).filter(
    (d) => !isWeekend(d),
  );
}

/** Les jours lundi-vendredi des 90 jours à partir de `from` inclus. */
export const horizonDays = (from: IsoDate) => weekdays(from, HORIZON_DAYS);

export interface Alert {
  tmaId: number;
  tmaName: string;
  date: IsoDate;
  period: Period;
  /** gap = aucune personne ; watch = une seule personne. */
  kind: "gap" | "watch";
  available: Member[];
  unavailable: (Member & { reason: "absent" | "inactive" })[];
}

/** Trous et « à surveiller », triés par date, puis matin avant après-midi, puis nom de TMA. */
export function buildAlerts(s: Snapshot, days: IsoDate[]): Alert[] {
  const alerts: Alert[] = [];
  for (const date of days) {
    for (const period of PERIODS) {
      for (const tma of s.tmas) {
        const c = couverture(s, date, period, tma.id);
        if (!c.open || c.available.length > 1) continue;
        alerts.push({
          tmaId: tma.id,
          tmaName: tma.name,
          date,
          period,
          kind: c.available.length === 0 ? "gap" : "watch",
          available: c.available,
          unavailable: c.unavailable,
        });
      }
    }
  }
  return alerts;
}

/** Clé d'une alerte dans l'URL (`?a=`) : on la compare à la liste calculée, on ne l'interprète jamais. */
export const alertKey = (a: Pick<Alert, "tmaId" | "date" | "period">) =>
  `${a.tmaId}_${a.date}_${a.period}`;

export interface GapChip {
  tmaName: string;
  date: IsoDate;
  /** « journée » quand matin et après-midi sont tous deux sans personne. */
  moment: "matin" | "après-midi" | "journée";
  /** Clé de la première demi-journée du trou, pour ouvrir « Pourquoi cette alerte ? ». */
  key: string;
  /** Noms des personnes absentes (pas le motif : il reste dans la couche d'accès). */
  absent: string[];
}

export interface GapSummary {
  /** Demi-journées sans personne. */
  count: number;
  tmaCount: number;
  chips: GapChip[];
}

/** Trous (0 personne) jusqu'à `lastDate` incluse, regroupés par TMA et par jour. */
export function summarizeGaps(alerts: Alert[], lastDate: IsoDate): GapSummary {
  const gaps = alerts.filter((a) => a.kind === "gap" && a.date <= lastDate);
  const chips: GapChip[] = [];
  for (const g of gaps) {
    const same = chips.find(
      (c) => c.tmaName === g.tmaName && c.date === g.date,
    );
    const absent = g.unavailable
      .filter((u) => u.reason === "absent")
      .map((u) => u.name);
    if (same) {
      same.moment = "journée";
      same.absent = [...new Set([...same.absent, ...absent])];
    } else {
      chips.push({
        tmaName: g.tmaName,
        date: g.date,
        moment: g.period === "MORNING" ? "matin" : "après-midi",
        key: alertKey(g),
        absent,
      });
    }
  }
  return {
    count: gaps.length,
    tmaCount: new Set(gaps.map((g) => g.tmaId)).size,
    chips,
  };
}

export interface OnCallTma {
  tmaId: number;
  name: string;
  days: { date: IsoDate; slots: [Coverage, Coverage] }[];
}

export type DayState =
  | { state: "gap" | "watch" | "ok" }
  | { state: "closed"; reason: "weekend" | "holiday" | "closure" };

/** Pire des deux demi-journées (0 personne < une seule < couvert) ; fermé seulement si les deux le sont. */
export function dayState([am, pm]: [Coverage, Coverage]): DayState {
  const open = [am, pm].filter((c) => c.open);
  if (open.length === 0) {
    return {
      state: "closed",
      reason: am.open ? "closure" : am.reason,
    };
  }
  const least = Math.min(...open.map((c) => (c.open ? c.available.length : 0)));
  return { state: least === 0 ? "gap" : least === 1 ? "watch" : "ok" };
}

export interface FriseRow {
  userId: number;
  name: string;
  level: number;
}

/** « none » : pas affectée ce jour-là (la rangée reste à sa place, vide). */
export interface FrisePill {
  level: number;
  state: "available" | "absent" | "inactive" | "none";
}

export interface FriseHalf {
  coverage: Coverage;
  /** Une pastille par rangée de la TMA, dans le même ordre chaque jour. */
  pills: FrisePill[];
  /** Clé `?a=` quand la demi-journée est une alerte (0 ou 1 personne), sinon null. */
  alertKey: string | null;
}

export interface FriseTma {
  tmaId: number;
  name: string;
  rows: FriseRow[];
  days: { date: IsoDate; state: DayState; halves: [FriseHalf, FriseHalf] }[];
  /** Demi-journées sans personne / avec une seule personne, sur les jours donnés. */
  gaps: number;
  watches: number;
}

const collator = new Intl.Collator("fr", { sensitivity: "base" });

/**
 * Vue C : pour chaque TMA, un état par jour (frise) et, par demi-journée, la pile des personnes
 * (disponible / absente). Tout vient de `couverture()` via `buildOnCall` : on ne fait que classer.
 */
export function buildFrise(s: Snapshot, days: IsoDate[]): FriseTma[] {
  return buildOnCall(s, days).map((t) => {
    const byUser = new Map<number, FriseRow>();
    for (const d of t.days) {
      for (const c of d.slots) {
        if (!c.open) continue;
        for (const m of [...c.available, ...c.unavailable]) {
          const known = byUser.get(m.userId);
          if (!known || m.level < known.level) {
            byUser.set(m.userId, {
              userId: m.userId,
              name: m.name,
              level: m.level,
            });
          }
        }
      }
    }
    const rows = [...byUser.values()].sort(
      (a, b) =>
        a.level - b.level ||
        collator.compare(a.name, b.name) ||
        a.userId - b.userId,
    );
    let gaps = 0;
    let watches = 0;
    const frise = t.days.map((d) => {
      const halves = d.slots.map((coverage, i): FriseHalf => {
        const period: Period = i === 0 ? "MORNING" : "AFTERNOON";
        const pills = rows.map((r): FrisePill => {
          if (!coverage.open) return { level: r.level, state: "none" };
          const free = coverage.available.find((m) => m.userId === r.userId);
          if (free) return { level: free.level, state: "available" };
          const away = coverage.unavailable.find((m) => m.userId === r.userId);
          if (away) {
            return {
              level: away.level,
              state: away.reason === "inactive" ? "inactive" : "absent",
            };
          }
          return { level: r.level, state: "none" };
        });
        const few = coverage.open && coverage.available.length <= 1;
        if (coverage.open && coverage.available.length === 0) gaps++;
        else if (few) watches++;
        return {
          coverage,
          pills,
          alertKey: few
            ? alertKey({ tmaId: t.tmaId, date: d.date, period })
            : null,
        };
      }) as [FriseHalf, FriseHalf];
      return { date: d.date, state: dayState(d.slots), halves };
    });
    return {
      tmaId: t.tmaId,
      name: t.name,
      rows,
      days: frise,
      gaps,
      watches,
    };
  });
}

/** Par TMA, par jour : la couverture du matin et de l'après-midi (disponibles dans l'ordre des niveaux). */
export function buildOnCall(s: Snapshot, days: IsoDate[]): OnCallTma[] {
  return s.tmas.map((tma) => ({
    tmaId: tma.id,
    name: tma.name,
    days: days.map((date) => ({
      date,
      slots: [
        couverture(s, date, "MORNING", tma.id),
        couverture(s, date, "AFTERNOON", tma.id),
      ],
    })),
  }));
}
