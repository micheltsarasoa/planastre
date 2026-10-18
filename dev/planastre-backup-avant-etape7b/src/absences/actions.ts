"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { ForbiddenError } from "../auth/guard.ts";
import { currentUser } from "../auth/session.ts";
import { getDb } from "../db/instance.ts";
import { declareAbsence, removeAbsence, type Outcome } from "./service.ts";

// Colle Next ↔ service : le service applique droits, validation, écriture et audit.
// Pas de formulaire côté client : le résultat revient dans l'URL (?status=…), comme /login.
async function run(
  formData: FormData,
  ok: "created" | "deleted",
  service: typeof declareAbsence,
): Promise<never> {
  let status: string;
  try {
    const out: Outcome = await service(
      getDb(),
      await currentUser(),
      Object.fromEntries(formData),
    );
    status = out.ok ? ok : out.error;
  } catch (e) {
    if (!(e instanceof ForbiddenError)) throw e;
    status = "forbidden";
  }
  // Le compteur « Alertes » de la navigation vit dans le layout : on le recalcule (étape 7).
  revalidatePath("/", "layout");
  // Hors du try : redirect() lève une exception interne que le catch ne doit pas avaler.
  redirect(`/absences?status=${status}`);
}

export async function declareAbsenceAction(formData: FormData): Promise<void> {
  await run(formData, "created", declareAbsence);
}

export async function removeAbsenceAction(formData: FormData): Promise<void> {
  await run(formData, "deleted", removeAbsence);
}
