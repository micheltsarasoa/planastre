import { headers } from "next/headers";
import { redirect } from "next/navigation";
import { devLogin } from "../../auth/actions.ts";
import { isLocalHost } from "../../auth/config.ts";
import { ROLE_LABEL } from "../../auth/rights.ts";
import { currentUser } from "../../auth/session.ts";
import { Button } from "@/components/ui/button";
import { getDb } from "../../db/instance.ts";
import { listLoginUsers } from "../../db/users.ts";

export const metadata = { title: "Connexion · Planastre" };

export default async function LoginPage({ searchParams }: PageProps<"/login">) {
  if (await currentUser()) redirect("/");
  const local = isLocalHost((await headers()).get("host"));
  const failed = (await searchParams).error !== undefined;
  const users = local ? await listLoginUsers(getDb()) : [];

  return (
    <div className="mx-auto w-full max-w-md p-6">
      <h1 className="text-xl font-semibold">Connexion</h1>
      {!local ? (
        <p role="alert" className="mt-4">
          La connexion de développement n&apos;est disponible que sur 127.0.0.1.
        </p>
      ) : (
        <form action={devLogin} className="mt-4">
          <p className="mb-3">Choisir un compte fictif :</p>
          {failed && (
            <p role="alert" className="mb-3">
              Compte introuvable ou désactivé.
            </p>
          )}
          <ul className="flex flex-col gap-2">
            {users.map((u) => (
              <li key={u.id}>
                <Button
                  type="submit"
                  name="userId"
                  value={u.id}
                  variant="secondary"
                  className="w-full justify-start"
                >
                  {u.name}{" "}
                  <span className="text-muted">· {ROLE_LABEL[u.role]}</span>
                </Button>
              </li>
            ))}
          </ul>
        </form>
      )}
    </div>
  );
}
