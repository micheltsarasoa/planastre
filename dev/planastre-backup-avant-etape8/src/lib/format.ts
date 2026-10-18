// Libellés de dates en français, calculés à la main depuis « YYYY-MM-DD » (jamais via Date locale :
// CLAUDE.md, règle 3).
import { dayOfWeek, daysBetween, type IsoDate } from "./dates.ts";

const DAY_SHORT = ["Dim", "Lun", "Mar", "Mer", "Jeu", "Ven", "Sam"];
const DAY_ABBR = ["dim.", "lun.", "mar.", "mer.", "jeu.", "ven.", "sam."];
const MONTH_ABBR = [
  "janv.",
  "févr.",
  "mars",
  "avr.",
  "mai",
  "juin",
  "juil.",
  "août",
  "sept.",
  "oct.",
  "nov.",
  "déc.",
];
const MONTH_LONG = [
  "janvier",
  "février",
  "mars",
  "avril",
  "mai",
  "juin",
  "juillet",
  "août",
  "septembre",
  "octobre",
  "novembre",
  "décembre",
];

const parts = (iso: IsoDate) => ({
  y: Number(iso.slice(0, 4)),
  m: Number(iso.slice(5, 7)),
  d: Number(iso.slice(8, 10)),
});

/** « Lun 19 » : entête de colonne. */
export function dayShort(iso: IsoDate): string {
  return `${DAY_SHORT[dayOfWeek(iso)]} ${parts(iso).d}`;
}

/** « lun. 19 oct. » */
export function dayLong(iso: IsoDate): string {
  const { m, d } = parts(iso);
  return `${DAY_ABBR[dayOfWeek(iso)]} ${d} ${MONTH_ABBR[m - 1]}`;
}

const DAY_FULL = [
  "dimanche",
  "lundi",
  "mardi",
  "mercredi",
  "jeudi",
  "vendredi",
  "samedi",
];

/** « lundi 19 octobre » */
export function dayFull(iso: IsoDate): string {
  const { m, d } = parts(iso);
  return `${DAY_FULL[dayOfWeek(iso)]} ${d} ${MONTH_LONG[m - 1]}`;
}

/** « Aujourd'hui », « Demain », « Dans 4 jours » (jours calendaires, `date` ≥ `today`). */
export function inDays(today: IsoDate, date: IsoDate): string {
  const n = daysBetween(today, date);
  if (n <= 0) return "Aujourd'hui";
  return n === 1 ? "Demain" : `Dans ${n} jours`;
}

/** « nov. » ; avec l’année pour janvier (« janv. 2027 »), repère de mois de la frise. */
export function monthLabel(iso: IsoDate, withYear = false): string {
  const { y, m } = parts(iso);
  return withYear ? `${MONTH_ABBR[m - 1]} ${y}` : MONTH_ABBR[m - 1]!;
}

/** « 19 – 30 octobre 2026 »,« 26 octobre – 6 novembre 2026 », « 28 décembre 2026 – 10 janvier 2027 » */
export function rangeLabel(from: IsoDate, to: IsoDate): string {
  const a = parts(from);
  const b = parts(to);
  if (a.y !== b.y) {
    return `${a.d} ${MONTH_LONG[a.m - 1]} ${a.y} – ${b.d} ${MONTH_LONG[b.m - 1]} ${b.y}`;
  }
  if (a.m !== b.m) {
    return `${a.d} ${MONTH_LONG[a.m - 1]} – ${b.d} ${MONTH_LONG[b.m - 1]} ${b.y}`;
  }
  return `${a.d} – ${b.d} ${MONTH_LONG[b.m - 1]} ${b.y}`;
}
