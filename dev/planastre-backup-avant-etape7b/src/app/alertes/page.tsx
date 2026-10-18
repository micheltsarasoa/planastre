import { CircleCheck } from "lucide-react";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ABSENCE_LABEL } from "../../absences/labels.ts";
import { can } from "../../auth/rights.ts";
import { requireUser } from "../../auth/session.ts";
import { absentKey, couverture, type Period } from "../../coverage/coverage.ts";
import { listAbsences } from "../../db/absences.ts";
import { loadHorizon } from "../../db/horizon.ts";
import { getDb } from "../../db/instance.ts";
import {
  alertKey,
  buildAlerts,
  HORIZON_DAYS,
  type Alert,
} from "../../horizon/view.ts";
import { addDays, todayParis } from "../../lib/dates.ts";
import { dayFull } from "../../lib/format.ts";
import { buttonVariants } from "@/components/ui/button";
import { PageHeader, plural, StatusBadge } from "../ui-bits.tsx";

export const metadata = { title: "Alertes · Planastre" };

const PERIOD_TEXT: Record<Period, string> = {
  MORNING: "matin",
  AFTERNOON: "après-midi",
};

export default async function AlertesPage({
  searchParams,
}: PageProps<"/alertes">) {
  const user = await requireUser();
  if (!can(user, "planning:read")) notFound();

  const db = getDb();
  const today = todayParis();
  const { days, snapshot } = await loadHorizon(db, today);
  const alerts = buildAlerts(snapshot, days);
  const gaps = alerts.filter((a) => a.kind === "gap").length;

  // `?a=` n'est jamais interprété : on le compare aux alertes calculées (sinon, la première).
  const sp = await searchParams;
  const selected =
    alerts.find((a) => alertKey(a) === sp.a) ?? alerts[0] ?? null;

  const byDate = new Map<string, Alert[]>();
  for (const a of alerts)
    byDate.set(a.date, [...(byDate.get(a.date) ?? []), a]);
  const near = addDays(today, 13);

  return (
    <>
      <PageHeader title="Alertes" />
      <div className="flex flex-wrap items-start gap-5 p-5">
        <div className="flex min-w-0 flex-[999_1_420px] flex-col gap-4">
          <p className="text-muted">
            {alerts.length === 0
              ? `Tout est couvert pour les ${HORIZON_DAYS} prochains jours.`
              : `${gaps} ${plural(gaps, "demi-journée sans personne", "demi-journées sans personne")} et ${alerts.length - gaps} à surveiller (une seule personne), sur les ${HORIZON_DAYS} prochains jours, du lundi au vendredi.`}
          </p>
          {alerts.length === 0 && (
            <p className="flex items-center gap-2 rounded-lg border border-line bg-raised p-4">
              <CircleCheck
                aria-hidden="true"
                size={18}
                className="text-ok-solid"
              />
              Aucune alerte.
            </p>
          )}
          {[...byDate].map(([date, list]) => (
            <section key={date} aria-labelledby={`jour-${date}`}>
              <h2
                id={`jour-${date}`}
                className="mb-2 flex items-baseline gap-2 text-sm font-semibold"
              >
                {dayFull(date)}
                {date <= near && (
                  <span className="text-xs font-normal text-muted">
                    dans les 14 prochains jours
                  </span>
                )}
              </h2>
              <ul className="flex flex-col gap-2">
                {list.map((a) => (
                  <li key={alertKey(a)}>
                    <AlertLink alert={a} current={selected === a} />
                  </li>
                ))}
              </ul>
            </section>
          ))}
        </div>

        {selected && (
          <Why
            alert={selected}
            other={otherHalf(snapshot, selected)}
            people={await peopleOf(user, selected)}
          />
        )}
      </div>
    </>
  );
}

function AlertLink({ alert: a, current }: { alert: Alert; current: boolean }) {
  return (
    <Link
      href={`/alertes?a=${alertKey(a)}`}
      aria-current={current ? "true" : undefined}
      className={`flex min-h-11 flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border bg-raised px-3.5 py-2.5 shadow-soft ${
        current ? "border-accent" : "border-line"
      }`}
    >
      <StatusBadge status={a.kind}>
        {a.kind === "gap" ? "0 personne" : "1 personne"}
      </StatusBadge>
      <span className="font-semibold">{a.tmaName}</span>
      <span className="text-muted">{PERIOD_TEXT[a.period]}</span>
      {a.kind === "watch" && (
        <span className="text-muted">· seule : {a.available[0]!.name}</span>
      )}
    </Link>
  );
}

type Snap = Awaited<ReturnType<typeof loadHorizon>>["snapshot"];

/** L'autre demi-journée du même jour, calculée par `couverture()` (jamais recalculée ici). */
function otherHalf(snapshot: Snap, a: Alert) {
  const period: Period = a.period === "MORNING" ? "AFTERNOON" : "MORNING";
  return { period, coverage: couverture(snapshot, a.date, period, a.tmaId) };
}

/**
 * Motif de chaque absence : seulement ce que la couche d'accès laisse voir à ce lecteur
 * (`reveal`), sinon « Absent ». Aucune requête en plus pour contourner le masquage.
 */
async function peopleOf(
  viewer: Awaited<ReturnType<typeof requireUser>>,
  a: Alert,
) {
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

function Why({
  alert: a,
  other,
  people,
}: {
  alert: Alert;
  other: Awaited<ReturnType<typeof otherHalf>>;
  people: Awaited<ReturnType<typeof peopleOf>>;
}) {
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
