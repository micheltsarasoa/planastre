import { CircleCheck } from "lucide-react";
import Link from "next/link";
import { notFound } from "next/navigation";
import { can } from "../../auth/rights.ts";
import { requireUser } from "../../auth/session.ts";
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
import { AlertWhy, PERIOD_TEXT } from "../alert-why.tsx";
import { PageHeader, plural, StatusBadge } from "../ui-bits.tsx";

export const metadata = { title: "Alertes · Planastre" };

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
          <AlertWhy alert={selected} snapshot={snapshot} viewer={user} />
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
