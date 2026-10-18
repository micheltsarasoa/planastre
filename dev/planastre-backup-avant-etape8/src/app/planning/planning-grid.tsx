import { CircleAlert, CircleCheck, TriangleAlert } from "lucide-react";
import { ABSENCE_LABEL } from "../../absences/labels.ts";
import { dayShort } from "../../lib/format.ts";
import type { IsoDate } from "../../lib/dates.ts";
import type {
  ClosedReason,
  CoverageCell,
  Group,
  PersonCell,
} from "../../planning/view.ts";

const CLOSED_TEXT: Record<ClosedReason, string> = {
  weekend: "week-end",
  holiday: "jour férié",
  closure: "TMA fermée",
};

export function coverageText(c: CoverageCell): string {
  if (c.state === "closed") return `Fermé (${CLOSED_TEXT[c.reason]})`;
  if (c.count === 0) return "Aucune personne disponible";
  const names = c.names.join(", ");
  return `${c.count} ${c.count === 1 ? "personne disponible" : "personnes disponibles"} : ${names}`;
}

// Alerte = couleur + icône + chiffre, jamais la couleur seule (CLAUDE.md, règle 9).
function CoverageBadge({ cell }: { cell: CoverageCell }) {
  const text = coverageText(cell);
  if (cell.state === "closed") {
    return (
      <td className="closed-cell h-7 border-l border-line" title={text}>
        <span className="sr-only">{text}</span>
      </td>
    );
  }
  const Icon =
    cell.state === "gap"
      ? TriangleAlert
      : cell.state === "watch"
        ? CircleAlert
        : CircleCheck;
  const tone = {
    gap: "bg-gap-strong-bg text-gap-strong-fg",
    watch: "bg-watch-bg text-watch-fg [&_svg]:text-watch-solid",
    ok: "bg-ok-bg text-ok-fg [&_svg]:text-ok-solid",
  }[cell.state];
  return (
    <td className="h-7 border-l border-line p-0.5" title={text}>
      <span
        className={`flex h-6 items-center justify-center gap-0.5 rounded-sm text-xs font-semibold ${tone}`}
      >
        <Icon aria-hidden="true" size={12} />
        <span aria-hidden="true">{cell.count}</span>
        <span className="sr-only">{text}</span>
      </span>
    </td>
  );
}

function PersonCellView({ cell }: { cell: PersonCell }) {
  if (cell.kind === "closed") {
    return (
      <td className="closed-cell h-7 border-l border-line">
        <span className="sr-only">Fermé</span>
      </td>
    );
  }
  if (cell.kind === "free") return <td className="h-7 border-l border-line" />;
  const { label, short } =
    cell.kind === "detail"
      ? ABSENCE_LABEL[cell.type]
      : { label: "Absent", short: "A" };
  return (
    <td
      className="h-7 border-l border-line p-0.5"
      title={
        cell.kind === "detail" && cell.comment
          ? `${label} : ${cell.comment}`
          : label
      }
    >
      <span className="flex h-6 items-center justify-center rounded-sm bg-absent-bg text-xs font-semibold text-absent-fg">
        <span aria-hidden="true">{short}</span>
        <span className="sr-only">{label}</span>
      </span>
    </td>
  );
}

export function PlanningGrid({
  groups,
  days,
  today,
  caption,
}: {
  groups: Group[];
  days: IsoDate[];
  today: IsoDate;
  caption: string;
}) {
  const columns = days.length * 2 + 1;
  return (
    <div
      role="region"
      aria-label="Planning des absences et de la couverture"
      tabIndex={0}
      className="overflow-x-auto rounded-control border border-line bg-raised shadow-soft"
    >
      <table className="w-full min-w-[1000px] border-collapse text-xs">
        <caption className="sr-only">{caption}</caption>
        <thead className="bg-surface">
          <tr>
            <th
              scope="col"
              rowSpan={2}
              className="w-52 px-3 py-2 text-left font-medium text-muted"
            >
              Personne · niveau
            </th>
            {days.map((d) => (
              <th
                key={d}
                scope="colgroup"
                colSpan={2}
                aria-current={d === today ? "date" : undefined}
                className={`border-l border-line pt-2 text-center font-semibold ${d === today ? "text-accent" : ""}`}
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
                className="border-l border-line pb-1 text-center font-normal text-muted"
              >
                <abbr title="Matin" className="no-underline">
                  M
                </abbr>
              </th>,
              <th
                key={`${d}-a`}
                scope="col"
                className="pb-1 text-center font-normal text-muted"
              >
                <abbr title="Après-midi" className="no-underline">
                  A
                </abbr>
              </th>,
            ])}
          </tr>
        </thead>
        {groups.map((g) => (
          <tbody key={g.tmaId ?? "none"} className="border-t border-line">
            <tr>
              <td colSpan={columns} className="px-3 pt-2.5 pb-1.5">
                <span className="text-sm font-semibold">{g.name}</span>
                {g.gaps > 0 && (
                  <span className="ml-3 inline-flex items-center gap-1 rounded-full bg-gap-bg px-2 py-0.5 font-semibold text-gap-fg">
                    <TriangleAlert
                      aria-hidden="true"
                      size={12}
                      className="text-gap-solid"
                    />
                    {g.gaps} sans personne
                  </span>
                )}
              </td>
            </tr>
            {g.coverage && (
              <tr>
                <th
                  scope="row"
                  className="px-3 py-0.5 text-left font-medium text-muted"
                >
                  Personnes disponibles
                </th>
                {g.coverage.map((c, i) => (
                  <CoverageBadge key={i} cell={c} />
                ))}
              </tr>
            )}
            {g.people.map((p) => (
              <tr key={p.userId}>
                <th
                  scope="row"
                  className="px-3 py-0.5 text-left text-sm font-normal"
                >
                  {p.level !== null && (
                    <span className="mr-2 inline-flex h-5 min-w-5 items-center justify-center rounded-sm border border-line bg-surface px-1 text-xs font-semibold text-muted">
                      N{p.level}
                    </span>
                  )}
                  {p.name}
                  {!p.active && (
                    <span className="ml-2 text-muted">(désactivé)</span>
                  )}
                </th>
                {p.cells.map((c, i) => (
                  <PersonCellView key={i} cell={c} />
                ))}
              </tr>
            ))}
          </tbody>
        ))}
      </table>
    </div>
  );
}
