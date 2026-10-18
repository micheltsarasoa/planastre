// Dates métier = texte "YYYY-MM-DD", calculées en Europe/Paris.
// Jamais new Date("YYYY-MM-DD") : il est lu en UTC (CLAUDE.md, règle 3).

export type IsoDate = string;

const ISO = /^(\d{4})-(\d{2})-(\d{2})$/;

function utcMs(iso: IsoDate): number {
  const m = ISO.exec(iso);
  if (!m) throw new Error(`Date invalide : ${iso}`);
  const [y, mo, d] = [Number(m[1]), Number(m[2]), Number(m[3])];
  const ms = Date.UTC(y, mo - 1, d);
  const back = new Date(ms);
  if (
    back.getUTCFullYear() !== y ||
    back.getUTCMonth() !== mo - 1 ||
    back.getUTCDate() !== d
  ) {
    throw new Error(`Date invalide : ${iso}`);
  }
  return ms;
}

function format(ms: number): IsoDate {
  const d = new Date(ms);
  const p = (n: number) => String(n).padStart(2, "0");
  return `${d.getUTCFullYear()}-${p(d.getUTCMonth() + 1)}-${p(d.getUTCDate())}`;
}

export function addDays(iso: IsoDate, n: number): IsoDate {
  return format(utcMs(iso) + n * 86_400_000);
}

/** 0 = dimanche … 6 = samedi */
export function dayOfWeek(iso: IsoDate): number {
  return new Date(utcMs(iso)).getUTCDay();
}

export function isWeekend(iso: IsoDate): boolean {
  const d = dayOfWeek(iso);
  return d === 0 || d === 6;
}

/** Le jour même s'il est un lundi, sinon le lundi suivant. */
export function nextMonday(iso: IsoDate): IsoDate {
  return addDays(iso, (8 - dayOfWeek(iso)) % 7);
}

const paris = new Intl.DateTimeFormat("en-CA", {
  timeZone: "Europe/Paris",
  year: "numeric",
  month: "2-digit",
  day: "2-digit",
});

export function todayParis(now: Date = new Date()): IsoDate {
  return paris.format(now);
}

export function isIsoDate(s: string): boolean {
  try {
    utcMs(s);
    return true;
  } catch {
    return false;
  }
}

/** Le lundi de la semaine qui contient `iso` (un dimanche appartient à la semaine qui finit). */
export function mondayOf(iso: IsoDate): IsoDate {
  return addDays(iso, -((dayOfWeek(iso) + 6) % 7));
}

/** Nombre de jours de `from` à `to` (négatif si `to` précède `from`). */
export function daysBetween(from: IsoDate, to: IsoDate): number {
  return Math.round((utcMs(to) - utcMs(from)) / 86_400_000);
}

/**
 * « YYYY-MM-DD » → Date locale à midi, pour les widgets de calendrier (react-day-picker).
 * Midi et constructeur local : aucun décalage de fuseau ni d'heure d'été (règle 3 : jamais
 * `new Date("YYYY-MM-DD")`, lu en UTC).
 */
export function isoToLocalNoon(iso: IsoDate): Date {
  utcMs(iso); // valide
  return new Date(
    Number(iso.slice(0, 4)),
    Number(iso.slice(5, 7)) - 1,
    Number(iso.slice(8, 10)),
    12,
  );
}

/** Date locale d'un widget de calendrier → « YYYY-MM-DD » (jour affiché, lu en local). */
export function localToIso(d: Date): IsoDate {
  const p = (n: number) => String(n).padStart(2, "0");
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

export interface PickedRange {
  from: IsoDate | null;
  /** Null tant que la fin n'est pas choisie (la période se limite alors au premier jour). */
  to: IsoDate | null;
}

/**
 * Clic sur un jour dans un sélecteur de période : une période complète repart de zéro
 * (au lieu de s'étendre), un premier jour attend le second, dans n'importe quel ordre.
 */
export function nextRange(current: PickedRange, clicked: IsoDate): PickedRange {
  if (current.from === null || current.to !== null) {
    return { from: clicked, to: null };
  }
  return clicked < current.from
    ? { from: clicked, to: current.from }
    : { from: current.from, to: clicked };
}
