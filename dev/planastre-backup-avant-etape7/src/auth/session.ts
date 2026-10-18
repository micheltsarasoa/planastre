// Colle Next ↔ logique pure : lit le cookie, relit l'utilisateur en base, applique la matrice.
// Toute page protégée appelle `requireUser()` ; les droits d’écriture sont dans auth/guard.ts.
import { cache } from "react";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { getDb } from "../db/instance.ts";
import { findUser, type UserRow } from "../db/users.ts";
import { authConfig } from "./config.ts";
import { verifySession } from "./session-token.ts";

export const SESSION_COOKIE = "planastre_session";

export const nowSeconds = () => Math.floor(Date.now() / 1000);

/** Utilisateur de la requête (actif, rôle relu en base), ou null. Une lecture par requête. */
export const currentUser = cache(async (): Promise<UserRow | null> => {
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return null;
  const id = verifySession(token, authConfig().secret, nowSeconds());
  if (id === null) return null;
  const user = await findUser(getDb(), id);
  return user?.active ? user : null;
});

/** Pages : sans session valide, renvoie vers la connexion. */
export async function requireUser(): Promise<UserRow> {
  const user = await currentUser();
  if (!user) redirect("/login");
  return user;
}
