import {
  addHolidayAction,
  deleteHolidayAction,
} from "../../../admin/actions.ts";
import { requireAdmin } from "../../../auth/session.ts";
import { listHolidays } from "../../../db/admin.ts";
import { getDb } from "../../../db/instance.ts";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { todayParis } from "../../../lib/dates.ts";
import { dayFull } from "../../../lib/format.ts";
import {
  AdminHeader,
  AdminStatus,
  Card,
  DataTable,
  Field,
} from "../admin-bits.tsx";

export const metadata = { title: "Jours fériés · Planastre" };

export default async function AdminHolidaysPage({
  searchParams,
}: PageProps<"/admin/feries">) {
  await requireAdmin();
  const sp = await searchParams;
  const today = todayParis();
  // Depuis le 1er janvier de l'année en cours : les fériés passés plus anciens n'intéressent plus.
  const holidays = await listHolidays(getDb(), `${today.slice(0, 4)}-01-01`);

  return (
    <>
      <AdminHeader active="/admin/feries" />
      <div className="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4 md:p-5">
        <AdminStatus status={sp.status} />

        <Card title="Ajouter un jour férié" id="ferie-nouveau">
          <form
            action={addHolidayAction}
            className="flex flex-wrap items-end gap-3"
          >
            <Field label="Date" className="w-40">
              <Input type="date" name="date" required />
            </Field>
            <Field label="Nom" className="w-60">
              <Input
                type="text"
                name="label"
                required
                maxLength={100}
                placeholder="Lundi de Pâques"
              />
            </Field>
            <Button type="submit">Ajouter</Button>
          </form>
          <p className="text-[13px] text-muted">
            Un jour férié ferme toutes les TMA : il n&apos;y a plus de
            couverture attendue ce jour-là. À saisir chaque année.
          </p>
        </Card>

        <Card title="Jours fériés saisis" id="ferie-liste">
          {holidays.length === 0 ? (
            <p className="text-muted">Aucun jour férié saisi.</p>
          ) : (
            <DataTable
              caption="Jours fériés depuis le début de l'année"
              heads={["Date", "Nom", "Actions"]}
            >
              {holidays.map((h) => (
                <tr key={h.date} className="border-t border-line">
                  <td className="px-3 py-1 whitespace-nowrap">
                    {dayFull(h.date)} {h.date.slice(0, 4)}
                  </td>
                  <td className="px-3 py-1">{h.label}</td>
                  <td className="px-3 py-1">
                    <form action={deleteHolidayAction}>
                      <input type="hidden" name="date" value={h.date} />
                      <Button
                        type="submit"
                        variant="secondary"
                        aria-label={`Supprimer ${h.label} du ${dayFull(h.date)} ${h.date.slice(0, 4)}`}
                      >
                        Supprimer
                      </Button>
                    </form>
                  </td>
                </tr>
              ))}
            </DataTable>
          )}
        </Card>
      </div>
    </>
  );
}
