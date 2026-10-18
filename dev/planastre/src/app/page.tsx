import Link from "next/link";
import { notFound } from "next/navigation";
import { can } from "../auth/rights.ts";
import { requireUser } from "../auth/session.ts";
import { couverture, type Period } from "../coverage/coverage.ts";
import { loadHorizon } from "../db/horizon.ts";
import { getDb } from "../db/instance.ts";
import { buildAlerts, summarizeGaps } from "../horizon/view.ts";
import { todayParis } from "../lib/dates.ts";
import { dayLong, inDays } from "../lib/format.ts";
import { teamTmaIds } from "../planning/view.ts";
import { Segmented, StatusBadge, plural, statusOf } from "./ui-bits.tsx";

export const metadata = { title: "Accueil · Planastre" };

const CLOSED_TEXT = {
  weekend: "week-end",
  holiday: "jour férié",
  closure: "TMA fermée",
} as const;
const MAX_CARDS = 5;

// Accueil = maquette « Mes alertes » : les trous de mes TMA, puis la couverture d'aujourd'hui.
export default async function Home({ searchParams }: PageProps<"/">) {
  const user = await requireUser();
  if (!can(user, "planning:read")) notFound();

  const today = todayParis();
  const { days, snapshot } = await loadHorizon(getDb(), today);
  const mine = teamTmaIds(snapshot, user.id);
  const scoped = mine.length > 0;
  const tmas = snapshot.tmas.filter((t) => !scoped || mine.includes(t.id));

  const alerts = buildAlerts(snapshot, days).filter((a) =>
    tmas.some((t) => t.id === a.tmaId),
  );
  const gaps = summarizeGaps(alerts, days.at(-1)!);
  const watches = alerts.filter((a) => a.kind === "watch").length;

  const sp = await searchParams;
  const period: Period = sp.p === "afternoon" ? "AFTERNOON" : "MORNING";

  return (
    <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4 md:p-5">
      <section aria-labelledby="alertes" className="flex flex-col gap-2.5">
        <h1 id="alertes" className="text-xl font-semibold tracking-tight">
          {gaps.count === 0
            ? scoped
              ? "Mes alertes : aucune demi-journée sans personne"
              : "Aucune demi-journée sans personne"
            : `${gaps.count} ${plural(gaps.count, "demi-journée sans personne", "demi-journées sans personne")}`}
        </h1>
        <ul className="flex flex-col gap-2.5">
          {gaps.chips.slice(0, MAX_CARDS).map((c) => (
            <li key={c.key}>
              <Link
                href={`/alertes?a=${c.key}`}
                className="block min-h-11 rounded-xl border border-gap-solid bg-raised px-3.5 py-3"
              >
                <span className="mb-1 flex flex-wrap items-center gap-2">
                  <StatusBadge status="gap">
                    {inDays(today, c.date)}
                  </StatusBadge>
                  <span className="text-[13px] text-muted">
                    {dayLong(c.date)}, {c.moment}
                  </span>
                </span>
                <span className="block font-semibold">{c.tmaName}</span>
                {c.absent.length > 0 && (
                  <span className="block text-[13px] text-muted">
                    Absents : {c.absent.join(", ")}
                  </span>
                )}
              </Link>
            </li>
          ))}
        </ul>
        {(gaps.chips.length > MAX_CARDS || watches > 0) && (
          <p className="text-[13px] text-muted">
            {gaps.chips.length > MAX_CARDS &&
              `et ${gaps.chips.length - MAX_CARDS} autres · `}
            {watches > 0 &&
              `${watches} ${plural(watches, "demi-journée à surveiller", "demi-journées à surveiller")} · `}
            <Link className="text-accent underline" href="/alertes">
              Toutes les alertes
            </Link>
          </p>
        )}
      </section>

      <section
        aria-labelledby="aujourdhui"
        className="overflow-hidden rounded-xl border border-line bg-raised"
      >
        <div className="flex flex-wrap items-center gap-2 px-3.5 pt-3 pb-2">
          <h2 id="aujourdhui" className="flex-1 text-[15px] font-semibold">
            Aujourd&apos;hui · {dayLong(today)}
          </h2>
          <Segmented
            label="Moment de la journée"
            items={[
              { href: "/", text: "Matin", active: period === "MORNING" },
              {
                href: "/?p=afternoon",
                text: "Après-midi",
                active: period === "AFTERNOON",
              },
            ]}
          />
        </div>
        <ul>
          {tmas.map((t) => {
            const c = couverture(snapshot, today, period, t.id);
            return (
              <li
                key={t.id}
                className="flex min-h-12 items-center gap-2.5 border-t border-line px-3.5 py-2.5"
              >
                <span className="w-20 shrink-0 font-semibold">{t.name}</span>
                {c.open ? (
                  <>
                    <span className="flex-1">
                      {c.available.length === 0
                        ? "Aucune personne disponible"
                        : c.available.map((m, i) => (
                            <span key={m.userId}>
                              {i > 0 && " · "}
                              {m.name}{" "}
                              <span className="text-muted">N{m.level}</span>
                            </span>
                          ))}
                    </span>
                    <StatusBadge status={statusOf(c.available.length)}>
                      {c.available.length}
                      <span className="sr-only">
                        {" "}
                        {plural(
                          c.available.length,
                          "personne disponible",
                          "personnes disponibles",
                        )}
                      </span>
                    </StatusBadge>
                  </>
                ) : (
                  <span className="flex-1 text-muted">
                    Fermé ({CLOSED_TEXT[c.reason]})
                  </span>
                )}
              </li>
            );
          })}
        </ul>
      </section>

      {can(user, "absence:write", user.id) && (
        <Link
          href="/absences"
          className="fixed right-4 bottom-21 z-10 inline-flex h-12 items-center rounded-full bg-accent px-5 font-semibold text-accent-fg shadow-pop md:hidden"
        >
          + Absence
        </Link>
      )}
    </div>
  );
}
