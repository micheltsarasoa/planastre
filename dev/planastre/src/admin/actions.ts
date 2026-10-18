"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { ForbiddenError } from "../auth/guard.ts";
import { currentUser } from "../auth/session.ts";
import { getDb } from "../db/instance.ts";
import {
  addClosures,
  addHoliday,
  createAssignment,
  createTma,
  createUser,
  deleteAssignment,
  deleteClosure,
  deleteHoliday,
  renameTma,
  updateAssignment,
  updateUser,
  type AdminOutcome,
} from "./service.ts";

// Colle Next ↔ service : le service applique droits, validation, écriture et audit.
// Le résultat revient dans l'URL (?status=…), comme pour les absences.
type Service = (...args: Parameters<typeof createTma>) => Promise<AdminOutcome>;

async function run(
  formData: FormData,
  service: Service,
  page: "tma" | "utilisateurs" | "feries",
  ok: "saved" | "deleted",
): Promise<never> {
  const raw = Object.fromEntries(formData);
  let status: string;
  let tma: string | undefined;
  try {
    const out = await service(getDb(), await currentUser(), raw);
    status = out.ok ? ok : out.error;
    // La page TMA se rouvre sur la TMA travaillée (ou sur celle qui vient d'être créée).
    // `back` n'est qu'un repère d'affichage : le service ne le lit jamais.
    tma = out.ok && out.id !== undefined ? String(out.id) : String(raw.back);
  } catch (e) {
    if (!(e instanceof ForbiddenError)) throw e;
    status = "forbidden";
  }
  // Pastille « Alertes » et bandeau des fériés vivent dans le layout : on les recalcule.
  revalidatePath("/", "layout");
  const query = new URLSearchParams();
  if (page === "tma" && tma && /^\d+$/.test(tma)) query.set("tma", tma);
  query.set("status", status);
  // Hors du try : redirect() lève une exception interne que le catch ne doit pas avaler.
  redirect(`/admin/${page}?${query}`);
}

export async function createUserAction(formData: FormData): Promise<void> {
  await run(formData, createUser, "utilisateurs", "saved");
}
export async function updateUserAction(formData: FormData): Promise<void> {
  await run(formData, updateUser, "utilisateurs", "saved");
}
export async function createTmaAction(formData: FormData): Promise<void> {
  await run(formData, createTma, "tma", "saved");
}
export async function renameTmaAction(formData: FormData): Promise<void> {
  await run(formData, renameTma, "tma", "saved");
}
export async function createAssignmentAction(
  formData: FormData,
): Promise<void> {
  await run(formData, createAssignment, "tma", "saved");
}
export async function updateAssignmentAction(
  formData: FormData,
): Promise<void> {
  await run(formData, updateAssignment, "tma", "saved");
}
export async function deleteAssignmentAction(
  formData: FormData,
): Promise<void> {
  await run(formData, deleteAssignment, "tma", "deleted");
}
export async function addClosuresAction(formData: FormData): Promise<void> {
  await run(formData, addClosures, "tma", "saved");
}
export async function deleteClosureAction(formData: FormData): Promise<void> {
  await run(formData, deleteClosure, "tma", "deleted");
}
export async function addHolidayAction(formData: FormData): Promise<void> {
  await run(formData, addHoliday, "feries", "saved");
}
export async function deleteHolidayAction(formData: FormData): Promise<void> {
  await run(formData, deleteHoliday, "feries", "deleted");
}
