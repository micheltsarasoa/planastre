import { TriangleAlert } from "lucide-react";
import Link from "next/link";
import type { GapSummary } from "../horizon/view.ts";
import { dayLong } from "../lib/format.ts";
import { plural } from "./ui-bits.tsx";

const MAX_CHIPS = 6;

/** Bandeau des trous (maquette A). Rien à afficher s'il n'y a aucun trou. */
export function GapBanner({
  summary,
  days,
}: {
  summary: GapSummary;
  /** Fenêtre annoncée, en jours (le texte doit dire la vérité sur ce qui est compté). */
  days: number;
}) {
  if (summary.count === 0) return null;
  return (
    <section
      aria-label="Trous de couverture"
      className="flex flex-wrap items-center gap-3 rounded-lg border border-gap-solid bg-gap-bg px-4 py-3"
    >
      <TriangleAlert
        aria-hidden="true"
        size={20}
        className="shrink-0 text-gap-solid"
      />
      <div className="min-w-60 flex-1">
        <p className="font-semibold text-gap-fg">
          {summary.count}{" "}
          {plural(
            summary.count,
            "demi-journée sans personne de disponible",
            "demi-journées sans personne de disponible",
          )}
        </p>
        <p className="text-[13px] text-muted">
          dans les {days} prochains jours, sur {summary.tmaCount} TMA
        </p>
      </div>
      <ul className="flex flex-wrap gap-2">
        {summary.chips.slice(0, MAX_CHIPS).map((c) => (
          <li key={c.key}>
            <Link
              href={`/alertes?a=${c.key}`}
              className="inline-flex min-h-7 items-center rounded-control border border-gap-solid bg-raised px-2.5 text-[13px] font-medium text-gap-fg pointer-coarse:min-h-11"
            >
              {c.tmaName} · {dayLong(c.date)} {c.moment}
            </Link>
          </li>
        ))}
        {summary.chips.length > MAX_CHIPS && (
          <li>
            <Link
              href="/alertes"
              className="inline-flex min-h-7 items-center px-1 text-[13px] font-medium text-accent underline pointer-coarse:min-h-11"
            >
              et {summary.chips.length - MAX_CHIPS} autres
            </Link>
          </li>
        )}
      </ul>
    </section>
  );
}
