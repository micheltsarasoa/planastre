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

/** Les jours lundi-vendredi des 90 jours à partir de `from` inclus (fériés et fermetures : voir `couverture()`). */
export function horizonDays(from: IsoDate): IsoDate[] {
  return Array.from({ length: HORIZON_DAYS }, (_, i) =>
    addDays(from, i),
  ).filter((d) => !isWeekend(d));
}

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
