import { createUserAction, updateUserAction } from "../../../admin/actions.ts";
import { ROLE_LABEL } from "../../../auth/rights.ts";
import { requireAdmin } from "../../../auth/session.ts";
import { listUsers } from "../../../db/admin.ts";
import { getDb } from "../../../db/instance.ts";
import type { Role } from "../../../db/schema.ts";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import {
  AdminHeader,
  AdminStatus,
  Card,
  DataTable,
  Field,
} from "../admin-bits.tsx";

export const metadata = { title: "Utilisateurs · Planastre" };

const ROLES = Object.keys(ROLE_LABEL) as Role[];

export default async function AdminUsersPage({
  searchParams,
}: PageProps<"/admin/utilisateurs">) {
  const me = await requireAdmin();
  const sp = await searchParams;
  const users = await listUsers(getDb());

  return (
    <>
      <AdminHeader active="/admin/utilisateurs" />
      <div className="mx-auto flex w-full max-w-5xl flex-col gap-4 p-4 md:p-5">
        <AdminStatus status={sp.status} />

        <Card title="Nouvel utilisateur" id="user-nouveau">
          <form
            action={createUserAction}
            className="flex flex-wrap items-end gap-3"
          >
            <Field label="Nom" className="w-52">
              <Input type="text" name="name" required maxLength={100} />
            </Field>
            <Field label="E-mail" className="w-64">
              <Input type="email" name="email" required maxLength={200} />
            </Field>
            <Field label="Rôle" className="w-44">
              <NativeSelect name="role" defaultValue="USER">
                {ROLES.map((r) => (
                  <option key={r} value={r}>
                    {ROLE_LABEL[r]}
                  </option>
                ))}
              </NativeSelect>
            </Field>
            <Button type="submit">Créer</Button>
          </form>
          <p className="text-[13px] text-muted">
            Visiteur : lit le planning. Utilisateur : saisit ses absences et
            peut être affecté à une TMA. Administrateur : gère tout.
          </p>
        </Card>

        <Card title="Utilisateurs" id="user-liste">
          <DataTable
            caption="Utilisateurs"
            heads={["Nom", "E-mail", "Rôle", "Actif", "Actions"]}
          >
            {users.map((u) => {
              const form = `u-${u.id}`;
              const self = u.id === me.id;
              return (
                <tr key={u.id} className="border-t border-line">
                  <td className="px-3 py-1">
                    <Input
                      type="text"
                      name="name"
                      form={form}
                      required
                      maxLength={100}
                      defaultValue={u.name}
                      aria-label={`Nom de ${u.name}`}
                      className="w-44"
                    />
                  </td>
                  <td className="px-3 py-1 text-muted">{u.email}</td>
                  <td className="px-3 py-1">
                    <NativeSelect
                      name="role"
                      form={form}
                      defaultValue={u.role}
                      disabled={self}
                      aria-label={`Rôle de ${u.name}`}
                    >
                      {ROLES.map((r) => (
                        <option key={r} value={r}>
                          {ROLE_LABEL[r]}
                        </option>
                      ))}
                    </NativeSelect>
                  </td>
                  <td className="px-3 py-1">
                    <label className="flex min-h-6 items-center gap-2 whitespace-nowrap">
                      <input
                        type="checkbox"
                        name="active"
                        value="1"
                        form={form}
                        defaultChecked={u.active}
                        disabled={self}
                        className="size-4"
                      />
                      {u.active ? "Actif" : "Désactivé"}
                      <span className="sr-only"> : {u.name}</span>
                    </label>
                  </td>
                  <td className="px-3 py-1">
                    <form id={form} action={updateUserAction}>
                      <input type="hidden" name="id" value={u.id} />
                      {self && (
                        // Les champs désactivés ne partent pas : on renvoie les valeurs inchangées.
                        <>
                          <input type="hidden" name="role" value={u.role} />
                          <input type="hidden" name="active" value="1" />
                        </>
                      )}
                      <Button
                        type="submit"
                        variant="secondary"
                        aria-label={`Enregistrer ${u.name}`}
                      >
                        Enregistrer
                      </Button>
                    </form>
                  </td>
                </tr>
              );
            })}
          </DataTable>
          <p className="text-[13px] text-muted">
            Un utilisateur désactivé ne peut plus se connecter et sort du calcul
            de couverture. Votre propre rôle et votre propre état ne se
            modifient pas ici. L&apos;e-mail ne change pas.
          </p>
        </Card>
      </div>
    </>
  );
}
