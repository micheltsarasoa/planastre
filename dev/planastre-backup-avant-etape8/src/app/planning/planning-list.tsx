import { CircleAlert, CircleCheck, TriangleAlert } from "lucide-react";
import { ABSENCE_LABEL } from "../../absences/labels.ts";
import type { IsoDate } from "../../lib/dates.ts";
import { dayLong } from "../../lib/format.ts";
import type { CoverageCell, Group } from "../../planning/view.ts";
import { coverageText } from "./planning-grid.tsx";

// Vue liste du téléphone : un bloc par jour, puis par TMA. Même modèle que la grille.
function Slot({ label, cell }: { label: string; cell: CoverageCell }) {
  if (cell.state === "closed") {
    return (
      <p className="text-muted">
        {label} : {coverageText(cell)}
      </p>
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
    <p className="flex items-start gap-2">
      <span className="w-20 shrink-0 pt-1">{label}</span>
      <span
        className={`inline-flex min-h-6 items-center gap-1 rounded-sm px-2 py-0.5 font-medium ${tone}`}
      >
        <Icon aria-hidden="true" size={14} />
        {coverageText(cell)}
      </span>
    </p>
  );
}

export function PlanningList({
  groups,
  days,
}: {
  groups: Group[];
  days: IsoDate[];
}) {
  return (
    <div className="flex flex-col gap-3">
      {days.map((date, di) => (
        <section
          key={date}
          aria-labelledby={`jour-${date}`}
          className="rounded-control border border-line bg-raised p-3 shadow-soft"
        >
          <h2 id={`jour-${date}`} className="mb-2 text-base font-semibold">
            {dayLong(date)}
          </h2>
          <ul className="flex flex-col gap-3">
            {groups.map((g) => {
              const absents = g.people.flatMap((p) =>
                (["MORNING", "AFTERNOON"] as const).flatMap((period, pi) => {
                  const cell = p.cells[di * 2 + pi]!;
                  if (cell.kind !== "absent" && cell.kind !== "detail")
                    return [];
                  const what =
                    cell.kind === "detail"
                      ? ABSENCE_LABEL[cell.type].label
                      : "Absent";
                  return [
                    `${p.name} (${what}, ${period === "MORNING" ? "matin" : "après-midi"})`,
                  ];
                }),
              );
              return (
                <li key={g.tmaId ?? "none"} className="flex flex-col gap-1">
                  <span className="font-semibold">{g.name}</span>
                  {g.coverage && (
                    <>
                      <Slot label="Matin" cell={g.coverage[di * 2]!} />
                      <Slot label="Après-midi" cell={g.coverage[di * 2 + 1]!} />
                    </>
                  )}
                  {absents.length > 0 && (
                    <p className="text-muted">
                      Absences : {absents.join(", ")}
                    </p>
                  )}
                </li>
              );
            })}
          </ul>
        </section>
      ))}
    </div>
  );
}
