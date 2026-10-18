import Link from "next/link";
import {
  addClosuresAction,
  createAssignmentAction,
  createTmaAction,
  deleteAssignmentAction,
  deleteClosureAction,
  renameTmaAction,
  updateAssignmentAction,
} from "../../../admin/actions.ts";
import { requireAdmin } from "../../../auth/session.ts";
import {
  listAssignments,
  listClosures,
  listTmas,
  type AssignmentRow,
} from "../../../db/admin.ts";
import { getDb } from "../../../db/instance.ts";
import { listStaff } from "../../../db/users.ts";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { ChoiceField } from "../../absences/fields.tsx";
import { dayLong } from "../../../lib/format.ts";
import { todayParis } from "../../../lib/dates.ts";
import {
  AdminHeader,
  AdminStatus,
  Card,
  DataTable,
  Field,
} from "../admin-bits.tsx";

export const metadata = { title: "TMA et affectations · Planastre" };

const stateOf = (a: AssignmentRow, today: string) =>
  a.end !== null && a.end < today
    ? "Terminée"
    : a.start > today
      ? "À venir"
      : "En cours";

export default async function AdminTmaPage({
  searchParams,
}: PageProps<"/admin/tma">) {
  await requireAdmin();
  const sp = await searchParams;
  const db = getDb();
  const today = todayParis();

  const tmas = await listTmas(db);
  const wanted = typeof sp.tma === "string" ? Number(sp.tma) : NaN;
  const current = tmas.find((t) => t.id === wanted) ?? tmas[0];
  const [assignments, closures, staff] = current
    ? await Promise.all([
        listAssignments(db, current.id),
        listClosures(db, current.id, today),
        listStaff(db),
      ])
    : [[], [], []];

  return (
    <>
      <AdminHeader active="/admin/tma" />
      <div className="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4 md:p-5">
        <AdminStatus status={sp.status} />

        <Card title="TMA" id="tma-liste">
          {tmas.length > 0 && (
            <nav aria-label="Choisir une TMA">
              <ul className="flex flex-wrap gap-2">
                {tmas.map((t) => (
                  <li key={t.id}>
                    <Link
                      href={`/admin/tma?tma=${t.id}`}
                      aria-current={t.id === current?.id ? "true" : undefined}
                      className={`inline-flex min-h-7 items-center rounded-control border px-3 pointer-coarse:min-h-11 ${
                        t.id === current?.id
                          ? "border-accent bg-accent-soft font-semibold text-accent"
                          : "border-line-strong bg-raised hover:bg-surface"
                      }`}
                    >
                      {t.name}
                    </Link>
                  </li>
                ))}
              </ul>
            </nav>
          )}
          <form
            action={createTmaAction}
            className="flex flex-wrap items-end gap-3"
          >
            <Field label="Nouvelle TMA" className="w-60">
              <Input type="text" name="name" required maxLength={100} />
            </Field>
            <Button type="submit">Créer la TMA</Button>
          </form>
        </Card>

        {current && (
          <>
            <Card title="Nom de la TMA" id="tma-nom">
              <form
                action={renameTmaAction}
                className="flex flex-wrap items-end gap-3"
              >
                <input type="hidden" name="id" value={current.id} />
                <input type="hidden" name="back" value={current.id} />
                <Field label="Nom" className="w-60">
                  <Input
                    type="text"
                    name="name"
                    required
                    maxLength={100}
                    defaultValue={current.name}
                  />
                </Field>
                <Button type="submit" variant="secondary">
                  Renommer
                </Button>
              </form>
            </Card>

            <Card
              title={`Affectations · ${current.name}`}
              id="tma-affectations"
            >
              <p className="text-[13px] text-muted">
                Niveau 1 = appelé en premier. Dates incluses ; sans date de fin,
                l&apos;affectation dure jusqu&apos;à nouvel ordre. Une même
                personne ne peut pas avoir deux périodes qui se chevauchent dans
                la même TMA.
              </p>
              {assignments.length === 0 ? (
                <p className="text-muted">Aucune affectation.</p>
              ) : (
                <DataTable
                  caption={`Affectations de ${current.name}`}
                  heads={[
                    "Personne",
                    "Niveau",
                    "Début",
                    "Fin",
                    "État",
                    "Actions",
                  ]}
                >
                  {assignments.map((a) => {
                    const form = `a-${a.id}`;
                    return (
                      <tr key={a.id} className="border-t border-line">
                        <th
                          scope="row"
                          className="px-3 py-1 text-left font-normal"
                        >
                          {a.userName}
                        </th>
                        <td className="px-3 py-1">
                          <Input
                            type="number"
                            name="level"
                            form={form}
                            min={1}
                            max={99}
                            required
                            defaultValue={a.level}
                            aria-label={`Niveau de ${a.userName}`}
                            className="w-16"
                          />
                        </td>
                        <td className="px-3 py-1">
                          <Input
                            type="date"
                            name="start"
                            form={form}
                            required
                            defaultValue={a.start}
                            aria-label={`Début de l'affectation de ${a.userName}`}
                            className="w-40"
                          />
                        </td>
                        <td className="px-3 py-1">
                          <Input
                            type="date"
                            name="end"
                            form={form}
                            defaultValue={a.end ?? ""}
                            aria-label={`Fin de l'affectation de ${a.userName} (vide : sans fin)`}
                            className="w-40"
                          />
                        </td>
                        <td className="px-3 py-1 whitespace-nowrap text-muted">
                          {stateOf(a, today)}
                        </td>
                        <td className="px-3 py-1">
                          <div className="flex gap-2">
                            <form id={form} action={updateAssignmentAction}>
                              <input type="hidden" name="id" value={a.id} />
                              <input
                                type="hidden"
                                name="back"
                                value={current.id}
                              />
                              <Button
                                type="submit"
                                variant="secondary"
                                aria-label={`Enregistrer l'affectation de ${a.userName}`}
                              >
                                Enregistrer
                              </Button>
                            </form>
                            <form action={deleteAssignmentAction}>
                              <input type="hidden" name="id" value={a.id} />
                              <input
                                type="hidden"
                                name="back"
                                value={current.id}
                              />
                              <Button
                                type="submit"
                                variant="secondary"
                                aria-label={`Supprimer l'affectation de ${a.userName} commencée le ${dayLong(a.start)} ${a.start.slice(0, 4)}`}
                              >
                                Supprimer
                              </Button>
                            </form>
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                </DataTable>
              )}

              <form
                action={createAssignmentAction}
                className="flex flex-wrap items-end gap-3 border-t border-line pt-3"
              >
                <input type="hidden" name="tmaId" value={current.id} />
                <input type="hidden" name="back" value={current.id} />
                {staff.length === 0 ? (
                  <p className="text-muted">
                    Aucune personne de rôle Utilisateur à affecter : créez-en
                    une dans « Utilisateurs ».
                  </p>
                ) : (
                  <>
                    <ChoiceField
                      label="Personne"
                      name="userId"
                      options={staff.map((p) => ({
                        value: String(p.userId),
                        label: p.name,
                      }))}
                      defaultValue={String(staff[0]!.userId)}
                    />
                    <Field label="Niveau" className="w-20">
                      <Input
                        type="number"
                        name="level"
                        min={1}
                        max={99}
                        required
                        defaultValue={1}
                      />
                    </Field>
                    <Field label="Début" className="w-40">
                      <Input
                        type="date"
                        name="start"
                        required
                        defaultValue={today}
                      />
                    </Field>
                    <Field label="Fin (facultatif)" className="w-40">
                      <Input type="date" name="end" />
                    </Field>
                    <Button type="submit">Ajouter l&apos;affectation</Button>
                  </>
                )}
              </form>
            </Card>

            <Card title={`Fermetures · ${current.name}`} id="tma-fermetures">
              <p className="text-[13px] text-muted">
                Jours où la TMA est fermée : aucune couverture n&apos;est
                attendue. Seuls les jours à venir sont listés ; les week-ends
                d&apos;une période sont ignorés.
              </p>
              {closures.length === 0 ? (
                <p className="text-muted">Aucune fermeture à venir.</p>
              ) : (
                <ul className="flex flex-wrap gap-2">
                  {closures.map((c) => (
                    <li key={c.id}>
                      <form
                        action={deleteClosureAction}
                        className="flex items-center gap-2 rounded-control border border-line bg-surface py-0.5 pr-0.5 pl-2.5"
                      >
                        <input type="hidden" name="id" value={c.id} />
                        <input type="hidden" name="back" value={current.id} />
                        <span>
                          {dayLong(c.date)} {c.date.slice(0, 4)}
                        </span>
                        <Button
                          type="submit"
                          variant="ghost"
                          aria-label={`Supprimer la fermeture du ${dayLong(c.date)} ${c.date.slice(0, 4)}`}
                        >
                          Supprimer
                        </Button>
                      </form>
                    </li>
                  ))}
                </ul>
              )}
              <form
                action={addClosuresAction}
                className="flex flex-wrap items-end gap-3 border-t border-line pt-3"
              >
                <input type="hidden" name="tmaId" value={current.id} />
                <input type="hidden" name="back" value={current.id} />
                <Field label="Du" className="w-40">
                  <Input
                    type="date"
                    name="from"
                    required
                    defaultValue={today}
                  />
                </Field>
                <Field label="Au (inclus)" className="w-40">
                  <Input type="date" name="to" required defaultValue={today} />
                </Field>
                <Button type="submit">Fermer la TMA</Button>
              </form>
            </Card>
          </>
        )}
      </div>
    </>
  );
}
