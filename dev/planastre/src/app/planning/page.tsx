import Link from "next/link";
import { notFound } from "next/navigation";
import { CircleAlert, CircleCheck, TriangleAlert } from "lucide-react";
import { ABSENCE_LABEL } from "../../absences/labels.ts";
import { can } from "../../auth/rights.ts";
import { requireUser } from "../../auth/session.ts";
import { listAbsences } from "../../db/absences.ts";
import { getDb } from "../../db/instance.ts";
import { loadSnapshot } from "../../db/snapshot.ts";
import { listStaff } from "../../db/users.ts";
import { buttonVariants } from "@/components/ui/button";
import { addDays, isIsoDate, mondayOf, todayParis } from "../../lib/dates.ts";
import { rangeLabel } from "../../lib/format.ts";
import { buildPlanning, teamTmaIds } from "../../planning/view.ts";
import { loadHorizon } from "../../db/horizon.ts";
import {
  alertKey,
  buildAlerts,
  buildFrise,
  summarizeGaps,
  weekdays,
} from "../../horizon/view.ts";
import { AlertWhy } from "../alert-why.tsx";
import { GapBanner } from "../gap-banner.tsx";
import { PageHeader, Segmented } from "../ui-bits.tsx";
import { Frise } from "./frise.tsx";
import { PlanningGrid } from "./planning-grid.tsx";
import { PlanningList } from "./planning-list.tsx";

export const metadata = { title: "Planning · Planastre" };

type Scope = "team" | "domain";
type Vue = "grille" | "frise";
// Longueur de la frise détaillée, en jours calendaires (maquette C : 2 semaines, 1 mois, 90 jours).
const RANGES = { "2s": 14, "1m": 28, "90j": 91 } as const;
type Range = keyof typeof RANGES;
const RANGE_TEXT: Record<Range, string> = {
  "2s": "2 semaines",
  "1m": "1 mois",
  "90j": "90 jours",
};

// Deux semaines affichées (maquette A) ; on navigue de semaine en semaine.
// Le bandeau des trous annonce les 14 prochains jours (maquette A), toutes TMA confondues.
const GAP_WINDOW = 14;
const OFFSETS = [0, 1, 2, 3, 4, 7, 8, 9, 10, 11];

export default async function PlanningPage({
  searchParams,
}: PageProps<"/planning">) {
  const user = await requireUser();
  if (!can(user, "planning:read")) notFound();

  const sp = await searchParams;
  const today = todayParis();
  const week =
    typeof sp.week === "string" && isIsoDate(sp.week) ? sp.week : today;
  const monday = mondayOf(week);
  const days = OFFSETS.map((n) => addDays(monday, n));
  const last = addDays(monday, 13);
  const vue: Vue = sp.vue === "frise" ? "frise" : "grille";
  const range: Range =
    typeof sp.plage === "string" && sp.plage in RANGES
      ? (sp.plage as Range)
      : "2s";
  // Le snapshot couvre exactement ce qui est dessiné (sinon `couverture()` verrait « aucune absence »).
  const snapshotEnd = addDays(monday, vue === "frise" ? RANGES[range] - 1 : 13);

  const db = getDb();
  const snapshot = await loadSnapshot(db, monday, snapshotEnd);
  const absences = await listAbsences(db, user, monday, last);
  const mine = teamTmaIds(snapshot, user.id);
  const scope: Scope =
    sp.scope === "team" || sp.scope === "domain"
      ? sp.scope
      : mine.length > 0
        ? "team"
        : "domain";
  const assigned = new Set(snapshot.assignments.map((a) => a.userId));
  const groups = buildPlanning({
    snapshot,
    absences,
    days,
    tmaIds: scope === "team" ? mine : null,
    unassigned: (await listStaff(db)).filter((p) => !assigned.has(p.userId)),
  });

  const horizon = await loadHorizon(db, today);
  const gaps = summarizeGaps(
    buildAlerts(horizon.snapshot, horizon.days),
    addDays(today, GAP_WINDOW - 1),
  );

  const href = (w: string, s: Scope, v: Vue = vue, r: Range = range) =>
    `/planning?week=${w}&scope=${s}${v === "frise" ? `&vue=frise&plage=${r}` : ""}`;

  // Vue C : mêmes fonctions que la grille (`couverture()` via `buildFrise`), sur la plage dessinée.
  const friseDays = weekdays(monday, RANGES[range]);
  const shown = new Set(
    scope === "team" ? mine : snapshot.tmas.map((t) => t.id),
  );
  const friseTmas = buildFrise(snapshot, friseDays).filter((t) =>
    shown.has(t.tmaId),
  );
  const overview = buildFrise(horizon.snapshot, horizon.days).filter((t) =>
    shown.has(t.tmaId),
  );
  const friseAlerts = buildAlerts(snapshot, friseDays);
  // `?a=` n'est jamais interprété : comparé aux alertes calculées, sinon la première de la plage affichée.
  const picked =
    friseAlerts.find((a) => alertKey(a) === sp.a) ??
    friseAlerts.find((a) => shown.has(a.tmaId)) ??
    null;
  const rangeText = rangeLabel(
    vue === "frise" ? friseDays[0]! : days[0]!,
    vue === "frise" ? friseDays.at(-1)! : days[days.length - 1]!,
  );
  // La légende ne cite que les types réellement visibles par ce lecteur.
  const seen = new Set(
    groups.flatMap((g) =>
      g.people.flatMap((p) =>
        p.cells.flatMap((c) => (c.kind === "detail" ? [c.type] : [])),
      ),
    ),
  );

  return (
    <>
      <PageHeader
        title={
          vue === "frise" ? (
            <>
              <span className="md:hidden">Planning</span>
              <span className="hidden md:inline">Frise de couverture</span>
            </>
          ) : (
            "Planning"
          )
        }
      >
        {/* Sur téléphone, la liste remplace la grille et la frise (CLAUDE.md, Interface). */}
        <div className="hidden md:block">
          <Segmented
            label="Vue"
            items={(["grille", "frise"] as const).map((v) => ({
              href: href(monday, scope, v),
              text: v === "grille" ? "Grille" : "Frise",
              active: vue === v,
            }))}
          />
        </div>
        {vue === "frise" && (
          <div className="hidden md:block">
            <Segmented
              label="Longueur de la frise"
              items={(Object.keys(RANGES) as Range[]).map((r) => ({
                href: href(monday, scope, "frise", r),
                text: RANGE_TEXT[r],
                active: range === r,
              }))}
            />
          </div>
        )}
        <Segmented
          label="Étendue"
          items={(["team", "domain"] as const).map((s) => ({
            href: href(monday, s),
            text: s === "team" ? "Équipe" : "Domaine",
            active: scope === s,
          }))}
        />
        <nav aria-label="Période" className="ml-auto flex items-center gap-1">
          <Link
            href={href(addDays(monday, -7), scope)}
            className={buttonVariants({ variant: "secondary" })}
          >
            <span aria-hidden="true">‹</span>
            <span className="sr-only">Semaine précédente</span>
          </Link>
          <span className="min-w-40 text-center text-[13px] font-medium">
            {rangeText}
          </span>
          <Link
            href={href(addDays(monday, 7), scope)}
            className={buttonVariants({ variant: "secondary" })}
          >
            <span aria-hidden="true">›</span>
            <span className="sr-only">Semaine suivante</span>
          </Link>
          <Link
            href={href(mondayOf(today), scope)}
            className={buttonVariants({ variant: "ghost" })}
          >
            Aujourd&apos;hui
          </Link>
        </nav>
        {can(user, "absence:write", user.id) && (
          <Link href="/absences" className={buttonVariants()}>
            Déclarer une absence
          </Link>
        )}
      </PageHeader>
      <div className="flex w-full max-w-full flex-col gap-4 p-5">
        <GapBanner summary={gaps} days={GAP_WINDOW} />

        {groups.length === 0 ? (
          <p className="rounded-control border border-line bg-raised p-4">
            Vous n&apos;êtes affecté à aucune TMA sur cette période.{" "}
            <Link
              className="text-accent underline"
              href={href(monday, "domain")}
            >
              Voir le domaine
            </Link>
            .
          </p>
        ) : (
          <>
            {vue === "frise" ? (
              <div className="hidden flex-wrap items-start gap-4 md:flex">
                <div className="min-w-0 flex-[999_1_640px]">
                  <Frise
                    overview={overview}
                    detail={friseTmas}
                    days={friseDays}
                    caption={`Frise de couverture du ${rangeText}`}
                    rangeText={rangeText}
                    selectedKey={picked ? alertKey(picked) : null}
                    hrefFor={(key) => `${href(monday, scope)}&a=${key}`}
                  />
                </div>
                {picked && (
                  <AlertWhy alert={picked} snapshot={snapshot} viewer={user} />
                )}
              </div>
            ) : (
              <div className="hidden md:block">
                <PlanningGrid
                  groups={groups}
                  days={days}
                  today={today}
                  caption={`Planning du ${rangeText}`}
                />
              </div>
            )}
            <div className="md:hidden">
              <PlanningList groups={groups} days={days} />
            </div>
          </>
        )}

        {/* La frise a sa propre légende ; sur téléphone la liste garde celle-ci. */}
        <ul
          className={`flex-wrap items-center gap-x-5 gap-y-1 text-xs text-muted ${vue === "frise" ? "flex md:hidden" : "flex"}`}
        >
          <li className="font-medium">Légende</li>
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
          <li className="flex items-center gap-1">
            <CircleCheck
              aria-hidden="true"
              size={12}
              className="text-ok-solid"
            />
            2 et plus : couvert
          </li>
          <li>
            <b>A</b> : absent
          </li>
          {[...seen].map((t) => (
            <li key={t}>
              <b>{ABSENCE_LABEL[t].short}</b> : {ABSENCE_LABEL[t].label}
            </li>
          ))}
          {!can(user, "absence:readReason", user.id) && (
            <li>
              Les motifs d&apos;absence ne sont visibles que de l&apos;intéressé
              et des administrateurs.
            </li>
          )}
        </ul>
      </div>
    </>
  );
}
