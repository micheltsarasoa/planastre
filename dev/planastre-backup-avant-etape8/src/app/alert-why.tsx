import Link from "next/link";
import { ABSENCE_LABEL } from "../absences/labels.ts";
import type { requireUser } from "../auth/session.ts";
import {
  absentKey,
  couverture,
  type Period,
  type Snapshot,
} from "../coverage/coverage.ts";
import { listAbsences } from "../db/absences.ts";
import { getDb } from "../db/instance.ts";
import type { Alert } from "../horizon/view.ts";
import { dayFull } from "../lib/format.ts";
import { buttonVariants } from "@/components/ui/button";
import { plural, StatusBadge } from "./ui-bits.tsx";

// Panneau « Pourquoi cette alerte ? » (maquette C) : partagé par /alertes et la frise du planning.

export const PERIOD_TEXT: Record<Period, string> = {
  MORNING: "matin",
  AFTERNOON: "après-midi",
};

type Viewer = Awaited<ReturnType<typeof requireUser>>;

/** L'autre demi-journée du même jour, calculée par `couverture()` (jamais recalculée ici). */
function otherHalf(snapshot: Snapshot, a: Alert) {
  const period: Period = a.period === "MORNING" ? "AFTERNOON" : "MORNING";
  return { period, coverage: couverture(snapshot, a.date, period, a.tmaId) };
}

/**
 * Motif de chaque absence : seulement ce que la couche d'accès laisse voir à ce lecteur
 * (`reveal`), sinon « Absent ». Aucune requête en plus pour contourner le masquage.
 */
async function peopleOf(viewer: Viewer, a: Alert) {
  const views = await listAbsences(getDb(), viewer, a.date, a.date);
  const byKey = new Map(
    views.map((v) => [absentKey(v.userId, v.date, v.period), v]),
  );
  return a.unavailable.map((u) => {
    const v = byKey.get(absentKey(u.userId, a.date, a.period));
    const what =
      u.reason === "inactive"
        ? "Compte désactivé"
        : v?.reveal
          ? `${ABSENCE_LABEL[v.type].label}, ${PERIOD_TEXT[a.period]}`
          : `Absent, ${PERIOD_TEXT[a.period]}`;
    return { ...u, what };
  });
}

export async function AlertWhy({
  alert: a,
  snapshot,
  viewer,
}: {
  alert: Alert;
  snapshot: Snapshot;
  viewer: Viewer;
}) {
  const other = otherHalf(snapshot, a);
  const people = await peopleOf(viewer, a);
  const otherNames =
    other.coverage.open && other.coverage.available.length > 0
      ? other.coverage.available.map((m) => m.name)
      : null;
  return (
    <aside
      aria-label="Pourquoi cette alerte ?"
      className="flex max-w-[360px] flex-[1_1_300px] flex-col gap-3 rounded-lg border border-line bg-raised p-4 shadow-soft"
    >
      <StatusBadge status={a.kind}>
        {a.kind === "gap" ? "0 personne" : "1 personne"}
      </StatusBadge>
      <h2 className="text-lg font-semibold tracking-tight">
        {a.tmaName}, {dayFull(a.date)}, {PERIOD_TEXT[a.period]}
      </h2>
      <p className="text-[13px] text-muted">
        Calcul : personnes affectées, moins les absentes sur cette demi-journée,
        moins les fermetures.
      </p>
      {a.kind === "watch" && (
        <p className="text-[13px]">
          Seule personne disponible : <b>{a.available[0]!.name}</b> (niveau{" "}
          {a.available[0]!.level}).
        </p>
      )}
      {people.length === 0 && a.kind === "gap" ? (
        <p className="text-[13px]">
          Aucune personne n&apos;est affectée à cette TMA ce jour-là.
        </p>
      ) : (
        <ul className="flex flex-col gap-2">
          {people.map((p) => (
            <li
              key={p.userId}
              className="flex items-center gap-2.5 rounded-control bg-surface px-2.5 py-2 text-[13px]"
            >
              <span className="w-12 font-semibold">{p.name}</span>
              <span className="w-6 text-muted">N{p.level}</span>
              <span className="flex-1">{p.what}</span>
            </li>
          ))}
        </ul>
      )}
      <p className="text-[13px] text-muted">
        Même jour, {PERIOD_TEXT[other.period]} :{" "}
        {otherNames ? (
          <>
            {otherNames.map((n, i) => (
              <span key={n}>
                {i > 0 && " puis "}
                <b className="font-semibold text-fg">{n}</b>
              </span>
            ))}{" "}
            {plural(otherNames.length, "disponible", "disponibles")}.
          </>
        ) : (
          "aucune personne disponible non plus."
        )}
      </p>
      <Link
        href={`/planning?week=${a.date}&scope=domain`}
        className={`${buttonVariants({ variant: "secondary" })} self-start`}
      >
        Ouvrir le planning
      </Link>
    </aside>
  );
}
