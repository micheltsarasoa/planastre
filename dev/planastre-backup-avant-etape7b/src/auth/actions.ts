"use server";

import { cookies, headers } from "next/headers";
import { redirect } from "next/navigation";
import { z } from "zod";
import { audit } from "../db/audit.ts";
import { getDb } from "../db/instance.ts";
import { findUser } from "../db/users.ts";
import { authConfig, isLocalHost } from "./config.ts";
import { currentUser, nowSeconds, SESSION_COOKIE } from "./session.ts";
import { SESSION_TTL_SECONDS, signSession } from "./session-token.ts";

const loginInput = z.object({ userId: z.coerce.number().int().positive() });

/** Faux login de développement (AUTH_MODE=dev) : choisir un compte, sans mot de passe. */
export async function devLogin(formData: FormData): Promise<void> {
  const { secret } = authConfig();
  if (!isLocalHost((await headers()).get("host"))) {
    throw new Error("Connexion de développement refusée.");
  }
  const { userId } = loginInput.parse({ userId: formData.get("userId") });
  const db = getDb();
  const user = await findUser(db, userId);
  if (!user?.active) {
    await audit(db, {
      actorId: null,
      action: "login.failed",
      entity: "user",
      entityId: userId,
    });
    redirect("/login?error=1");
  }
  (await cookies()).set(
    SESSION_COOKIE,
    signSession(user.id, secret, nowSeconds()),
    {
      httpOnly: true,
      sameSite: "lax",
      path: "/",
      maxAge: SESSION_TTL_SECONDS,
      // ponytail: pas de `secure` tant que le faux login tourne en http sur 127.0.0.1.
      // Le SSO derrière le proxy TLS de l'IT remplacera ce cookie avant toute production.
    },
  );
  await audit(db, {
    actorId: user.id,
    action: "login",
    entity: "user",
    entityId: user.id,
  });
  redirect("/");
}

export async function logout(): Promise<void> {
  const user = await currentUser();
  if (user) {
    await audit(getDb(), {
      actorId: user.id,
      action: "logout",
      entity: "user",
      entityId: user.id,
    });
  }
  (await cookies()).delete(SESSION_COOKIE);
  redirect("/login");
}
