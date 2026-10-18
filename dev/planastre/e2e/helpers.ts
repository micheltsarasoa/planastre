import AxeBuilder from "@axe-core/playwright";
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
  // La connexion aboutit quand la redirection vers l’accueil est faite (sinon la navigation suivante l’annule).
  await expect(page).toHaveURL(/\/$/);
}

// `pageRulesOff` : règles de page entière, sans objet quand une liste est ouverte (Base UI masque alors
// le reste de la page à dessein ; la page est contrôlée en entier, liste fermée, par les autres tests).
export async function expectNoViolations(page: Page, pageRulesOff = false) {
  const axe = new AxeBuilder({ page });
  if (pageRulesOff) {
    axe.disableRules(["aria-hidden-focus", "page-has-heading-one", "region"]);
  }
  const { violations } = await axe.analyze();
  expect(
    violations.map(
      (v) => `${v.id}: ${v.nodes.map((n) => n.target.join(" ")).join(" | ")}`,
    ),
  ).toEqual([]);
}

/** Ouvre le sélecteur de période et clique le premier puis le dernier jour (un seul clic si identiques). */
export async function pickRange(page: Page, from: string, to: string) {
  await page.getByRole("button", { name: /^Période/ }).click();
  const dialog = page.getByRole("dialog", { name: "Choisir la période" });
  for (const iso of from === to ? [from] : [from, to]) {
    const day = dialog.locator(`td[data-day="${iso}"] button`);
    for (let i = 0; i < 12 && !(await day.isVisible()); i++) {
      await dialog
        .locator("button.rdp-button_next, [class*=button_next]")
        .first()
        .click();
    }
    await day.click();
  }
  await dialog.getByRole("button", { name: "Valider" }).click();
}

/** Choisit une option dans un combobox : on tape pour filtrer, puis on clique l’option. */
export async function choose(page: Page, label: string, option: string) {
  const input = page.getByLabel(label, { exact: true });
  await input.click();
  await input.press("Control+A");
  await input.pressSequentially(option); // vraies frappes : la liste se filtre même si le texte est déjà celui du choix
  await page.getByRole("option", { name: option }).click();
}

export async function declare(
  page: Page,
  opts: {
    type: string;
    comment?: string;
    userId?: number;
    person?: string;
    date?: string;
  },
) {
  await page.goto("/absences");
  if (opts.userId !== undefined) {
    // Simule une requête falsifiée : on change l’identifiant caché avant l’envoi.
    await page
      .locator('input[name="userId"]')
      .evaluate(
        (el, id) => ((el as HTMLInputElement).value = String(id)),
        opts.userId,
      );
  }
  if (opts.person) await choose(page, "Personne", opts.person);
  await pickRange(page, opts.date ?? FRIDAY, opts.date ?? FRIDAY);
  await choose(page, "Type", opts.type);
  if (opts.comment) await page.getByLabel(/Commentaire/).fill(opts.comment);
  await page.getByRole("button", { name: "Enregistrer" }).click();
}
