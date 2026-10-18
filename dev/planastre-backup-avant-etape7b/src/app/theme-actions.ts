"use server";

import { cookies } from "next/headers";
import { z } from "zod";
import { THEMES, THEME_COOKIE } from "./theme.ts";

// ponytail: ni authorizeActor() ni audit_log ici. C'est une préférence d'affichage du visiteur,
// sans donnée métier, accessible aussi sur /login. Plafond : dès qu'une préférence est stockée
// en base ou a un effet sur les données, repasser par authorizeActor() + audit.
export async function setTheme(formData: FormData) {
  const parsed = z.enum(THEMES).safeParse(formData.get("theme"));
  if (!parsed.success) return;
  (await cookies()).set(THEME_COOKIE, parsed.data, {
    httpOnly: true,
    sameSite: "lax",
    path: "/",
    maxAge: 60 * 60 * 24 * 365,
  });
}
