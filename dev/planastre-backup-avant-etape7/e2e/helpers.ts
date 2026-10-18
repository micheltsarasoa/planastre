import { expect, type Page } from "@playwright/test";
import Database from "better-sqlite3";
import { E2E_DB } from "./constants.ts";
import { addDays, nextMonday, todayParis } from "../src/lib/dates.ts";

// Même calcul que le seed : la semaine des maquettes commence au prochain lundi.
export const MONDAY = nextMonday(todayParis());
export const FRIDAY = addDays(MONDAY, 4);
export const planningUrl = (scope = "domain") =>
  `/planning?week=${MONDAY}&scope=${scope}`;

/** Lecture seule de la base e2e, pour vérifier ce que l'interface ne montre pas. */
export function query<T>(sql: string, ...params: unknown[]): T[] {
  const db = new Database(E2E_DB, { readonly: true });
  try {
    return db.prepare(sql).all(...params) as T[];
  } finally {
    db.close();
  }
}

export const userId = (name: string) =>
  query<{ id: number }>("select id from users where name = ?", name)[0]!.id;

export async function login(page: Page, name: string) {
  await page.context().clearCookies({ name: "planastre_session" });
  await page.goto("/login");
  await page.getByRole("button", { name: new RegExp(`^${name}`) }).click();
  // La connexion aboutit quand la redirection vers le planning est faite (sinon la navigation suivante l’annule).
  await expect(page).toHaveURL(/\/planning/);
}
