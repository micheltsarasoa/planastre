import Link from "next/link";
import { Check, CircleX } from "lucide-react";
import {
  declareAbsenceAction,
  removeAbsenceAction,
} from "../../absences/actions.ts";
import {
  ABSENCE_LABEL,
  ABSENCE_TYPES,
  MOMENT_LABEL,
  MOMENTS,
} from "../../absences/labels.ts";
import { can } from "../../auth/rights.ts";
import { requireUser } from "../../auth/session.ts";
import { listManageableAbsences } from "../../db/absences.ts";
import { getDb } from "../../db/instance.ts";
import { listStaff } from "../../db/users.ts";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { ChoiceField, DateRangeField } from "./fields.tsx";
import { addDays, mondayOf, todayParis } from "../../lib/dates.ts";
import { dayLong } from "../../lib/format.ts";

export const metadata = { title: "Absences · Planastre" };

// Résultat d'une action, lu dans l'URL. Valeur inconnue : aucun message.
const MESSAGES: Record<string, { text: string; error: boolean }> = {
  created: { text: "Absence enregistrée.", error: false },
  deleted: { text: "Absence supprimée.", error: false },
  invalid: {
    text: "Dates, type ou commentaire invalides (les week-ends seuls ne comptent pas).",
    error: true,
  },
  conflict: {
    text: "Une absence existe déjà sur cette période : supprimez-la d'abord.",
    error: true,
  },
  unknown_user: { text: "Personne introuvable.", error: true },
  not_found: { text: "Absence introuvable.", error: true },
  forbidden: { text: "Action refusée.", error: true },
};

export default async function AbsencesPage({
  searchParams,
}: PageProps<"/absences">) {
  const user = await requireUser();
  const sp = await searchParams;
  const status = typeof sp.status === "string" ? sp.status : "";
  const message = Object.hasOwn(MESSAGES, status)
    ? MESSAGES[status]
    : undefined;

  const db = getDb();
  const today = todayParis();
  const canWrite = can(user, "absence:write", user.id);
  const isAdmin = can(user, "admin:manage");
  const staff = isAdmin ? await listStaff(db) : [];
  const upcoming = canWrite
    ? await listManageableAbsences(db, user, today, addDays(today, 365))
    : [];

  return (
    <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
      <h1 className="text-lg font-semibold">Absences</h1>

      {message && (
        <p
          role={message.error ? "alert" : "status"}
          className="flex items-center gap-2 rounded-control border border-line-strong bg-surface px-3 py-2"
        >
          {message.error ? (
            <CircleX aria-hidden="true" size={16} />
          ) : (
            <Check aria-hidden="true" size={16} />
          )}
          {message.text}
        </p>
      )}

      {!canWrite ? (
        <p className="rounded-control border border-line bg-raised p-4">
          Votre compte est en lecture seule : vous ne pouvez pas déclarer
          d&apos;absence.{" "}
          <Link href="/planning" className="text-accent underline">
            Voir le planning
          </Link>
          .
        </p>
      ) : (
        <form
          action={declareAbsenceAction}
          className="flex flex-col gap-4 rounded-control border border-line bg-raised p-4 shadow-soft"
        >
          <h2 className="text-base font-semibold">Déclarer une absence</h2>

          {isAdmin ? (
            <ChoiceField
              label="Personne"
              name="userId"
              options={staff.map((p) => ({
                value: String(p.userId),
                label: p.name,
              }))}
              defaultValue={String(staff[0]?.userId ?? "")}
            />
          ) : (
            <>
              <input type="hidden" name="userId" value={user.id} />
              <p>
                Pour : <strong>{user.name}</strong>
              </p>
            </>
          )}

          <DateRangeField
            label="Période (bornes incluses)"
            fromName="from"
            toName="to"
            defaultFrom={today}
            defaultTo={today}
          />

          <fieldset className="flex flex-wrap gap-x-5 gap-y-1">
            <legend className="mb-1">Moment</legend>
            {MOMENTS.map((m) => (
              <label key={m} className="flex min-h-6 items-center gap-2">
                <input
                  type="radio"
                  name="moment"
                  value={m}
                  defaultChecked={m === "FULL"}
                />
                {MOMENT_LABEL[m]}
              </label>
            ))}
          </fieldset>

          <ChoiceField
            label="Type"
            name="type"
            options={ABSENCE_TYPES.map((t) => ({
              value: t,
              label: ABSENCE_LABEL[t].label,
            }))}
            defaultValue={ABSENCE_TYPES[0]}
          />

          <label className="flex flex-col gap-1">
            Commentaire (facultatif)
            <Input
              type="text"
              name="comment"
              maxLength={100}
              aria-describedby="comment-hint"
            />
            <span id="comment-hint" className="text-xs text-muted">
              Visible de vous et des administrateurs seulement. Les autres
              lisent « Absent ». Week-ends ignorés.
            </span>
          </label>

          <Button type="submit" className="self-start">
            Enregistrer
          </Button>
        </form>
      )}

      {canWrite && (
        <section aria-labelledby="a-venir" className="flex flex-col gap-2">
          <h2 id="a-venir" className="text-base font-semibold">
            {isAdmin
              ? "Absences à venir (tout le monde)"
              : "Mes absences à venir"}
          </h2>
          {upcoming.length === 0 ? (
            <p className="text-muted">Aucune absence à venir.</p>
          ) : (
            <div className="overflow-x-auto rounded-control border border-line bg-raised">
              <table className="w-full border-collapse">
                <caption className="sr-only">Absences à venir</caption>
                <thead className="bg-surface text-left text-xs text-muted">
                  <tr>
                    {isAdmin && (
                      <th scope="col" className="px-3 py-2">
                        Personne
                      </th>
                    )}
                    <th scope="col" className="px-3 py-2">
                      Jour
                    </th>
                    <th scope="col" className="px-3 py-2">
                      Moment
                    </th>
                    <th scope="col" className="px-3 py-2">
                      Type
                    </th>
                    <th scope="col" className="px-3 py-2">
                      Commentaire
                    </th>
                    <th scope="col" className="px-3 py-2">
                      <span className="sr-only">Action</span>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  {upcoming.map((a) => {
                    const when = `${dayLong(a.date)}, ${a.period === "MORNING" ? "matin" : "après-midi"}`;
                    return (
                      <tr key={a.id} className="border-t border-line">
                        {isAdmin && <td className="px-3 py-1">{a.userName}</td>}
                        <td className="px-3 py-1">{dayLong(a.date)}</td>
                        <td className="px-3 py-1">
                          {a.period === "MORNING" ? "Matin" : "Après-midi"}
                        </td>
                        <td className="px-3 py-1">
                          {ABSENCE_LABEL[a.type].label}
                        </td>
                        <td className="px-3 py-1">{a.comment}</td>
                        <td className="px-3 py-1 text-right">
                          <form action={removeAbsenceAction}>
                            <input type="hidden" name="id" value={a.id} />
                            <Button
                              type="submit"
                              variant="secondary"
                              aria-label={`Supprimer l'absence de ${isAdmin ? `${a.userName}, ` : ""}${when}`}
                            >
                              Supprimer
                            </Button>
                          </form>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
          <p className="text-xs text-muted">
            <Link
              href={`/planning?week=${mondayOf(today)}`}
              className="text-accent underline"
            >
              Retour au planning
            </Link>
          </p>
        </section>
      )}
    </div>
  );
}
