import { expect, test } from "@playwright/test";
import { expectNoViolations, login, MONDAY, query, userId } from "./helpers.ts";
import { addDays, nextMonday } from "../src/lib/dates.ts";
import { dayLong } from "../src/lib/format.ts";

// Les scénarios partagent une base (e2e/prepare-db.ts) : ils s'exécutent dans l'ordre. Ceux qui
// écrivent le font loin de l'horizon de 90 jours et défont ce qu'ils ont fait, pour ne pas
// changer les alertes que comptent les autres fichiers.
test.describe.configure({ mode: "serial" });

const count = (table: string) =>
  query<{ n: number }>(`select count(*) as n from ${table}`)[0]!.n;
const denied = () =>
  query<{ n: number }>(
    "select count(*) as n from audit_log where action = 'authz.denied' and entity = 'admin:manage'",
  )[0]!.n;

test.describe("accès", () => {
  for (const who of ["Visiteur", "Alice"]) {
    test(`${who} : pas d'entrée de menu, pages d'administration introuvables, refus journalisé`, async ({
      page,
    }) => {
      await login(page, who);
      await expect(
        page.getByRole("link", { name: "TMA et affectations" }),
      ).toHaveCount(0);
      const before = denied();
      for (const path of ["tma", "utilisateurs", "feries"]) {
        const res = await page.goto(`/admin/${path}`);
        expect(res?.status()).toBe(404);
      }
      expect(denied()).toBe(before + 3);
    });
  }
});

test.describe("administrateur", () => {
  test("menu, trois pages sans violation axe, pas de bandeau des fériés (2027 saisi)", async ({
    page,
  }) => {
    await login(page, "Admin");
    await expect(
      page.getByText("Administration", { exact: true }),
    ).toBeVisible();
    await page
      .getByRole("link", { name: "TMA et affectations" })
      .first()
      .click();
    await expect(page).toHaveURL(/\/admin\/tma/);
    await expect(
      page.getByRole("region", { name: "Jours fériés manquants" }),
    ).toHaveCount(0);
    await expectNoViolations(page);

    await page.goto("/admin/utilisateurs");
    await expect(
      page.getByRole("heading", { name: "Utilisateurs" }),
    ).toBeVisible();
    await expectNoViolations(page);

    await page.goto("/admin/feries");
    await expect(
      page.getByRole("cell", { name: "Armistice 1918" }).first(),
    ).toBeVisible();
    await expectNoViolations(page);
  });

  test("une affectation qui chevauche la précédente est refusée : message sobre, aucune ligne ajoutée", async ({
    page,
  }) => {
    await login(page, "Admin");
    await page.goto("/admin/tma");
    // Client A (première TMA par ordre alphabétique) : Alice y est affectée depuis un an, sans fin.
    const before = count("assignments");
    await page.getByRole("button", { name: "Ajouter l'affectation" }).click();
    await expect(
      page.getByRole("alert").filter({ hasText: "déjà affectée à cette TMA" }),
    ).toBeVisible();
    expect(count("assignments")).toBe(before);
    // Le message ne dit rien de plus (pas de détail interne).
    await expectNoViolations(page);
  });

  test("une fermeture lointaine s'ajoute puis se supprime, les deux actions sont journalisées", async ({
    page,
  }) => {
    await login(page, "Admin");
    const day = nextMonday(addDays(MONDAY, 500));
    const before = count("closures");
    await page.goto("/admin/tma");
    await page.getByLabel("Du", { exact: true }).fill(day);
    await page.getByLabel("Au (inclus)").fill(day);
    await page.getByRole("button", { name: "Fermer la TMA" }).click();
    await expect(
      page.getByRole("status").filter({ hasText: "Enregistré" }),
    ).toBeVisible();
    expect(count("closures")).toBe(before + 1);

    const label = `${dayLong(day)} ${day.slice(0, 4)}`;
    await page
      .getByRole("button", { name: `Supprimer la fermeture du ${label}` })
      .click();
    await expect(
      page.getByRole("status").filter({ hasText: "Supprimé" }),
    ).toBeVisible();
    expect(count("closures")).toBe(before);

    const log = query<{ action: string; entity: string; entity_id: string }>(
      "select action, entity, entity_id from audit_log where action like 'closure.%' order by id",
    );
    expect(log.map((l) => l.action)).toEqual([
      "closure.create",
      "closure.delete",
    ]);
  });

  test("un administrateur ne peut pas se rétrograder (désactivé dans l'interface, forcé refusé côté serveur)", async ({
    page,
  }) => {
    await login(page, "Admin");
    await page.goto("/admin/utilisateurs");
    await expect(page.getByLabel("Rôle de Admin")).toBeDisabled();
    // Requête falsifiée : le champ caché du rôle est remplacé avant l'envoi.
    await page
      .locator(`form#u-${userId("Admin")} input[name="role"]`)
      .evaluate((el) => ((el as HTMLInputElement).value = "VISITOR"));
    await page.getByRole("button", { name: "Enregistrer Admin" }).click();
    await expect(
      page.getByRole("alert").filter({ hasText: "votre propre rôle" }),
    ).toBeVisible();
    expect(
      query<{ role: string }>("select role from users where name = 'Admin'")[0]!
        .role,
    ).toBe("ADMIN");
  });
});
