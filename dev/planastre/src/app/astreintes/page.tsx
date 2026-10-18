import { notFound } from "next/navigation";
import { can } from "../../auth/rights.ts";
import { requireUser } from "../../auth/session.ts";
import type { Coverage } from "../../coverage/coverage.ts";
import { loadHorizon } from "../../db/horizon.ts";
import { getDb } from "../../db/instance.ts";
import { buildOnCall, HORIZON_DAYS } from "../../horizon/view.ts";
import { todayParis } from "../../lib/dates.ts";
import { dayLong } from "../../lib/format.ts";
import { PageHeader, StatusBadge } from "../ui-bits.tsx";

export const metadata = { title: "Astreintes · Planastre" };

const CLOSED_TEXT = {
  weekend: "week-end",
  holiday: "jour férié",
  closure: "TMA fermée",
} as const;

function Slot({ c }: { c: Coverage }) {
  if (!c.open) return <span className="text-muted">Fermé</span>;
  if (c.available.length === 0) {
    return <StatusBadge status="gap">Aucune personne</StatusBadge>;
  }
  return (
    <ol className="flex flex-wrap items-center gap-x-2.5 gap-y-1">
      {c.available.map((m) => (
        <li key={m.userId} className="flex items-center gap-1">
          <span className="inline-flex h-5 min-w-5 items-center justify-center rounded-sm border border-line bg-surface px-1 text-xs font-semibold text-muted">
            N{m.level}
          </span>
          {m.name}
        </li>
      ))}
      {c.available.length === 1 && (
        <li>
          <StatusBadge status="watch">à surveiller</StatusBadge>
        </li>
      )}
    </ol>
  );
}

export default async function AstreintesPage() {
  const user = await requireUser();
  if (!can(user, "planning:read")) notFound();

  const { days, snapshot } = await loadHorizon(getDb(), todayParis());
  const tmas = buildOnCall(snapshot, days);

  return (
    <>
      <PageHeader title="Astreintes" />
      <div className="flex flex-col gap-5 p-5">
        <p className="max-w-prose text-muted">
          Qui couvre chaque TMA, demi-journée par demi-journée, dans
          l&apos;ordre des niveaux, sur les {HORIZON_DAYS} prochains jours
          (lundi au vendredi). Calculé depuis les affectations, les absences et
          les fermetures : rien n&apos;est saisi à la main.
        </p>
        {tmas.map((t) => (
          <section
            key={t.tmaId}
            aria-labelledby={`tma-${t.tmaId}`}
            className="rounded-lg border border-line bg-raised shadow-soft"
          >
            <h2
              id={`tma-${t.tmaId}`}
              className="px-4 pt-3 pb-1 text-sm font-semibold"
            >
              {t.name}
            </h2>
            <table className="w-full border-collapse text-[13px]">
              <caption className="sr-only">
                Personnes disponibles pour {t.name}, par jour
              </caption>
              <thead>
                <tr className="text-left text-xs text-muted">
                  <th scope="col" className="px-4 py-1.5 font-medium">
                    Jour
                  </th>
                  <th scope="col" className="px-2 py-1.5 font-medium">
                    Matin
                  </th>
                  <th scope="col" className="px-2 py-1.5 font-medium">
                    Après-midi
                  </th>
                </tr>
              </thead>
              <tbody>
                {t.days.map((d) => {
                  const [am, pm] = d.slots;
                  return (
                    <tr key={d.date} className="border-t border-line align-top">
                      <th
                        scope="row"
                        className="w-28 px-4 py-1.5 text-left font-medium md:w-32"
                      >
                        {dayLong(d.date)}
                      </th>
                      {!am.open && !pm.open ? (
                        <td colSpan={2} className="px-2 py-1.5 text-muted">
                          Fermé ({CLOSED_TEXT[am.reason]})
                        </td>
                      ) : (
                        <>
                          <td className="px-2 py-1.5">
                            <Slot c={am} />
                          </td>
                          <td className="px-2 py-1.5">
                            <Slot c={pm} />
                          </td>
                        </>
                      )}
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </section>
        ))}
      </div>
    </>
  );
}
