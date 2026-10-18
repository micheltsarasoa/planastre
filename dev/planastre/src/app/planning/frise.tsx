import { CircleAlert, TriangleAlert } from "lucide-react";
import Link from "next/link";
import type { Coverage } from "../../coverage/coverage.ts";
import type {
  DayState,
  FriseHalf,
  FrisePill,
  FriseTma,
} from "../../horizon/view.ts";
import type { IsoDate } from "../../lib/dates.ts";
import { dayFull, dayLong, dayShort, monthLabel } from "../../lib/format.ts";
import { plural } from "../ui-bits.tsx";

// Vue C « Frise de couverture » (maquette C). Aucun calcul ici : tout vient de `buildFrise()`,
// donc de `couverture()` ; on ne fait que dessiner.

const CLOSED_TEXT = {
  weekend: "week-end",
  holiday: "jour férié",
  closure: "TMA fermée",
} as const;

const LEVEL_BG = ["bg-level-1", "bg-level-2", "bg-level-3"] as const;
const levelBg = (level: number) =>
  LEVEL_BG[Math.min(Math.max(level, 1), 3) - 1]!;

const PERIOD_NAME = ["matin", "après-midi"] as const;

function halfText(tma: string, date: IsoDate, i: 0 | 1, c: Coverage) {
  const head = `${tma}, ${dayFull(date)}, ${PERIOD_NAME[i]} : `;
  if (!c.open) return `${head}fermé (${CLOSED_TEXT[c.reason]})`;
  if (c.available.length === 0) return `${head}aucune personne disponible`;
  const names = c.available.map((m) => `${m.name} (N${m.level})`).join(", ");
  const n = c.available.length;
  return `${head}${n} ${plural(n, "personne disponible", "personnes disponibles")} : ${names}`;
}

function dayText(tma: string, date: IsoDate, s: DayState) {
  const head = `${tma}, ${dayLong(date)} : `;
  if (s.state === "closed") return `${head}fermé (${CLOSED_TEXT[s.reason]})`;
  if (s.state === "gap")
    return `${head}aucune personne sur au moins une demi-journée`;
  if (s.state === "watch")
    return `${head}une seule personne sur au moins une demi-journée`;
  return `${head}couvert`;
}

// ── Panneau 1 : tout l'horizon d'un coup d'œil, une case par jour ─────────────────────────────

const CELL: Record<DayState["state"], string> = {
  gap: "bg-gap-strong-bg text-gap-strong-fg",
  watch: "border border-watch-solid bg-watch-bg text-watch-fg",
  ok: "bg-ok-bg",
  closed: "closed-cell",
};
const CELL_GLYPH = { gap: "0", watch: "1", ok: "", closed: "" } as const;

function Overview({
  tmas,
  windowFirst,
  windowLast,
}: {
  tmas: FriseTma[];
  windowFirst: IsoDate;
  windowLast: IsoDate;
}) {
  const days = tmas[0]?.days.map((d) => d.date) ?? [];
  const cols = {
    gridTemplateColumns: `repeat(${days.length}, minmax(0, 1fr))`,
  };
  const inWindow = days.flatMap((d, i) =>
    d >= windowFirst && d <= windowLast ? [i] : [],
  );
  // Un libellé de mois à la première case de chaque mois.
  const months = days.flatMap((d, i) =>
    i === 0 || d.slice(5, 7) !== days[i - 1]!.slice(5, 7)
      ? [{ i, text: monthLabel(d, d.slice(5, 7) === "01") }]
      : [],
  );
  return (
    <section
      aria-labelledby="frise-apercu"
      className="rounded-lg border border-line bg-raised p-4 shadow-soft"
    >
      <h2 id="frise-apercu" className="text-sm font-semibold">
        {Math.round(days.length / 5)} semaines d&apos;un coup d&apos;œil{" "}
        <span className="font-normal text-muted">
          une case = un jour, la pire demi-journée compte
        </span>
      </h2>
      <div className="mt-3 flex flex-col gap-1.5">
        {tmas.map((t) => (
          <div key={t.tmaId} className="flex items-center gap-3">
            <span className="w-24 shrink-0 text-[13px] font-semibold">
              {t.name}
            </span>
            <ul
              aria-label={`${t.name} : aperçu jour par jour`}
              className="grid min-w-0 flex-1 gap-0.5"
              style={cols}
            >
              {t.days.map((d) => (
                <li
                  key={d.date}
                  aria-hidden={d.state.state === "ok" || undefined}
                  className={`flex h-4 items-center justify-center rounded-[3px] text-[9px] leading-none font-bold ${CELL[d.state.state]}`}
                >
                  <span aria-hidden="true">{CELL_GLYPH[d.state.state]}</span>
                  {(d.state.state === "gap" || d.state.state === "watch") && (
                    <span className="sr-only">
                      {dayText(t.name, d.date, d.state)}
                    </span>
                  )}
                </li>
              ))}
            </ul>
          </div>
        ))}
        <div className="flex gap-3" aria-hidden="true">
          <span className="w-24 shrink-0" />
          <div
            className="grid min-w-0 flex-1 gap-0.5 text-xs text-muted"
            style={cols}
          >
            {inWindow.length > 0 && (
              <span
                className="border-t-2 border-accent pt-0.5 whitespace-nowrap text-accent"
                style={{
                  gridColumn: `${inWindow[0]! + 1} / ${inWindow.at(-1)! + 2}`,
                }}
              >
                Affiché ci-dessous
              </span>
            )}
          </div>
        </div>
        <div className="flex gap-3" aria-hidden="true">
          <span className="w-24 shrink-0" />
          <div
            className="grid min-w-0 flex-1 gap-0.5 text-xs text-muted"
            style={cols}
          >
            {months.map((m) => (
              <span
                key={m.i}
                className="whitespace-nowrap"
                style={{ gridColumn: `${m.i + 1} / span 6` }}
              >
                {m.text}
              </span>
            ))}
          </div>
        </div>
      </div>
    </section>
  );
}

// ── Panneau 2 : demi-journée par demi-journée, une pile par TMA ──────────────────────────────

function Pill({ pill }: { pill: FrisePill }) {
  const look =
    pill.state === "available"
      ? levelBg(pill.level)
      : pill.state === "none"
        ? "invisible"
        : "border border-dashed border-line-strong bg-gap-bg";
  return (
    <span aria-hidden="true" className={`block h-3.5 rounded-sm ${look}`} />
  );
}

const BADGE_TONE = {
  gap: "bg-gap-strong-bg text-gap-strong-fg",
  watch:
    "bg-watch-bg text-watch-fg [&_svg]:text-watch-solid border border-watch-solid",
};

function HalfCell({
  tma,
  date,
  index,
  half,
  selected,
  hrefFor,
}: {
  tma: string;
  date: IsoDate;
  index: 0 | 1;
  half: FriseHalf;
  selected: boolean;
  hrefFor: (key: string) => string;
}) {
  const c = half.coverage;
  const text = halfText(tma, date, index, c);
  const few = c.open && c.available.length <= 1;
  const body = (
    <>
      <span className="flex h-5 items-center justify-center">
        {few && (
          <span
            aria-hidden="true"
            className={`inline-flex h-4 min-w-5 items-center justify-center gap-px rounded-sm px-0.5 text-[10px] font-bold ${
              BADGE_TONE[c.available.length === 0 ? "gap" : "watch"]
            }`}
          >
            {c.available.length === 0 ? (
              <TriangleAlert size={9} />
            ) : (
              <CircleAlert size={9} />
            )}
            {c.available.length}
          </span>
        )}
      </span>
      <span className="mt-0.5 flex flex-col gap-0.5">
        {half.pills.map((p, i) => (
          <Pill key={i} pill={p} />
        ))}
      </span>
      <span className="sr-only">{text}</span>
    </>
  );
  return (
    <td
      className={`min-w-6 p-0.5 align-top ${index === 0 ? "border-l border-line" : ""}`}
    >
      {half.alertKey ? (
        <Link
          href={hrefFor(half.alertKey)}
          aria-current={selected ? "true" : undefined}
          className={`block rounded-sm px-px pb-0.5 ${selected ? "bg-accent-soft ring-2 ring-accent" : "hover:bg-surface"}`}
        >
          {body}
        </Link>
      ) : (
        <div className="px-px pb-0.5">{body}</div>
      )}
    </td>
  );
}

function RowSummary({ tma }: { tma: FriseTma }) {
  return (
    <>
      <span className="block text-[13px] font-semibold">{tma.name}</span>
      {tma.gaps > 0 && (
        <span className="flex items-start gap-1 text-xs font-semibold text-gap-fg">
          <TriangleAlert
            aria-hidden="true"
            size={12}
            className="mt-0.5 shrink-0 text-gap-solid"
          />
          {tma.gaps} sans personne
        </span>
      )}
      {tma.watches > 0 && (
        <span className="flex items-start gap-1 text-xs font-semibold text-watch-fg">
          <CircleAlert
            aria-hidden="true"
            size={12}
            className="mt-0.5 shrink-0 text-watch-solid"
          />
          {tma.watches} à surveiller
        </span>
      )}
    </>
  );
}

function Detail({
  tmas,
  days,
  caption,
  rangeText,
  selectedKey,
  hrefFor,
}: {
  tmas: FriseTma[];
  days: IsoDate[];
  caption: string;
  rangeText: string;
  selectedKey: string | null;
  hrefFor: (key: string) => string;
}) {
  return (
    <section
      aria-labelledby="frise-detail"
      className="rounded-lg border border-line bg-raised p-4 shadow-soft"
    >
      <h2 id="frise-detail" className="text-sm font-semibold">
        {rangeText}, demi-journée par demi-journée{" "}
        <span className="font-normal text-muted">
          chaque pile = les personnes de la TMA, pleine si disponible, vide si
          absente
        </span>
      </h2>
      <div
        role="region"
        aria-label="Frise détaillée, défilement horizontal"
        tabIndex={0}
        // `relative` : sans lui, les textes `sr-only` (position absolue) échappent au défilement et élargissent la page.
        className="relative mt-3 overflow-x-auto"
      >
        <table
          className="w-full border-collapse text-xs"
          style={{ minWidth: 120 + days.length * 2 * 26 }}
        >
          <caption className="sr-only">{caption}</caption>
          <thead>
            <tr>
              <th
                scope="col"
                rowSpan={2}
                className="w-28 text-left font-medium text-muted"
              >
                TMA
              </th>
              {days.map((d) => (
                <th
                  key={d}
                  scope="colgroup"
                  colSpan={2}
                  className="border-l border-line pb-0.5 text-center font-semibold"
                >
                  {dayShort(d)}
                </th>
              ))}
            </tr>
            <tr>
              {days.flatMap((d) => [
                <th
                  key={`${d}-m`}
                  scope="col"
                  className="border-l border-line pb-1 text-center text-[10px] font-normal text-muted"
                >
                  <abbr title="Matin" className="no-underline">
                    M
                  </abbr>
                </th>,
                <th
                  key={`${d}-a`}
                  scope="col"
                  className="pb-1 text-center text-[10px] font-normal text-muted"
                >
                  <abbr title="Après-midi" className="no-underline">
                    A
                  </abbr>
                </th>,
              ])}
            </tr>
          </thead>
          {tmas.map((t) => (
            <tbody key={t.tmaId} className="border-t border-line">
              <tr>
                <th
                  scope="row"
                  className="py-2 pr-2 text-left align-top font-normal"
                >
                  <RowSummary tma={t} />
                </th>
                {t.days.map((d) =>
                  d.state.state === "closed" ? (
                    <td
                      key={d.date}
                      colSpan={2}
                      className="closed-cell border-l border-line"
                    >
                      <span className="sr-only">
                        {dayText(t.name, d.date, d.state)}
                      </span>
                    </td>
                  ) : (
                    d.halves.map((h, i) => (
                      <HalfCell
                        key={`${d.date}-${i}`}
                        tma={t.name}
                        date={d.date}
                        index={i as 0 | 1}
                        half={h}
                        selected={
                          h.alertKey !== null && h.alertKey === selectedKey
                        }
                        hrefFor={hrefFor}
                      />
                    ))
                  ),
                )}
              </tr>
            </tbody>
          ))}
        </table>
      </div>
      <ul className="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 border-t border-line pt-3 text-xs text-muted">
        <li className="font-medium">Légende</li>
        {[1, 2, 3].map((n) => (
          <li key={n} className="flex items-center gap-1.5">
            <span
              aria-hidden="true"
              className={`h-2.5 w-4 rounded-sm ${levelBg(n)}`}
            />
            niveau {n}
          </li>
        ))}
        <li className="flex items-center gap-1.5">
          <span
            aria-hidden="true"
            className="h-2.5 w-4 rounded-sm border border-dashed border-line-strong bg-gap-bg"
          />
          absent
        </li>
        <li className="flex items-center gap-1">
          <TriangleAlert
            aria-hidden="true"
            size={12}
            className="text-gap-solid"
          />
          0 : aucune personne
        </li>
        <li className="flex items-center gap-1">
          <CircleAlert
            aria-hidden="true"
            size={12}
            className="text-watch-solid"
          />
          1 : une seule personne
        </li>
      </ul>
    </section>
  );
}

export function Frise({
  overview,
  detail,
  days,
  caption,
  rangeText,
  selectedKey,
  hrefFor,
}: {
  /** Tout l'horizon (depuis aujourd'hui), pour le panneau « d'un coup d'œil ». */
  overview: FriseTma[];
  detail: FriseTma[];
  days: IsoDate[];
  caption: string;
  rangeText: string;
  selectedKey: string | null;
  hrefFor: (key: string) => string;
}) {
  return (
    <div className="flex min-w-0 flex-col gap-4">
      <Overview
        tmas={overview}
        windowFirst={days[0]!}
        windowLast={days.at(-1)!}
      />
      <Detail
        tmas={detail}
        days={days}
        caption={caption}
        rangeText={rangeText}
        selectedKey={selectedKey}
        hrefFor={hrefFor}
      />
    </div>
  );
}
