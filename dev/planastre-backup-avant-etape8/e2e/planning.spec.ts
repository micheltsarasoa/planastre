import AxeBuilder from "@axe-core/playwright";
import { expect, test, type Page } from "@playwright/test";
import {
  declare,
  FRIDAY,
  login,
  planningUrl,
  query,
  userId,
} from "./helpers.ts";
import { dayLong } from "../src/lib/format.ts";

// Les scénarios partagent une base (e2e/prepare-db.ts) : ils s'exécutent dans l'ordre.
test.describe.configure({ mode: "serial" });

const SECRETS = /Maladie|SICK|Rendez-vous secret/i;

/** Case de la ligne « Personnes disponibles » d'une TMA (jour 0 = lundi de la 1re semaine). */
const coverageCell = (
  page: Page,
  tma: string,
  day: number,
  afternoon = false,
) =>
  page
    .getByRole("table")
    .locator("tbody")
    .filter({ hasText: tma })
    .getByRole("row", { name: /Personnes disponibles/ })
    .getByRole("cell")
    .nth(day * 2 + (afternoon ? 1 : 0));

const personCell = (page: Page, name: string, day: number, afternoon = false) =>
  page
    .getByRole("table")
    .getByRole("row")
    .filter({ has: page.getByRole("rowheader", { name: new RegExp(name) }) })
    .getByRole("cell")
    .nth(day * 2 + (afternoon ? 1 : 0));

// `pageRulesOff` : règles de page entière, sans objet quand une liste est ouverte (Base UI masque alors
// le reste de la page à dessein ; la page est contrôlée en entier, liste fermée, par les autres tests).
async function expectNoViolations(page: Page, pageRulesOff = false) {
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

test.describe("couverture affichée (données du seed)", () => {
  test("le visiteur voit lundi matin « Aucune personne disponible » pour Client A, l'après-midi correct", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    await page.goto(planningUrl());
    await expect(coverageCell(page, "Client A", 0)).toContainText(
      "Aucune personne disponible",
    );
    await expect(coverageCell(page, "Client A", 0, true)).toContainText(
      "2 personnes disponibles : Alice, Bob",
    );
    await expect(coverageCell(page, "Client C", 4)).toContainText("TMA fermée");
  });
});

test.describe("Alice déclare une absence", () => {
  test("la couverture change, le visiteur et un collègue lisent « Absent », jamais « Maladie »", async ({
    page,
  }) => {
    // Avant : Client A vendredi matin = Alice + Bob.
    await login(page, "Alice");
    await page.goto(planningUrl());
    await expect(coverageCell(page, "Client A", 4)).toContainText(
      "2 personnes disponibles : Alice, Bob",
    );

    await declare(page, {
      type: "Maladie",
      comment: "Rendez-vous secret",
    });
    await expect(page.getByRole("status")).toHaveText("Absence enregistrée.");

    // Après : il ne reste que Bob → « une seule personne ».
    await page.goto(planningUrl());
    await expect(coverageCell(page, "Client A", 4)).toContainText(
      "1 personne disponible : Bob",
    );
    // Alice voit son propre motif…
    await expect(personCell(page, "Alice", 4)).toContainText("Maladie");

    // …le visiteur et un collègue lisent « Absent », et le HTML brut ne contient aucun motif.
    for (const name of ["Visiteur", "Bob"]) {
      await login(page, name);
      const res = await page.goto(planningUrl());
      expect(await res!.text()).not.toMatch(SECRETS);
      await expect(personCell(page, "Alice", 4)).toContainText("Absent");
      await expect(personCell(page, "Alice", 4)).not.toContainText("Maladie");
    }
  });
});

test.describe("suppression", () => {
  test("Alice supprime l’absence qu’elle vient de déclarer (le vendredi seulement)", async ({
    page,
  }) => {
    await login(page, "Alice");
    await page.goto("/absences");
    // Le nom accessible du bouton contient le jour : « Supprimer l'absence de ven. 23 oct., matin ».
    const friday = page.getByRole("button", {
      name: `Supprimer l'absence de ${dayLong(FRIDAY)}`,
    });
    expect(await friday.count()).toBe(2); // matin + après-midi
    for (let n = 2; n > 0; n--) {
      await friday.first().click();
      await expect(page.getByRole("status")).toHaveText("Absence supprimée.");
    }
    expect(
      query(
        "select id from absences where user_id = ? and date = ?",
        userId("Alice"),
        FRIDAY,
      ),
    ).toHaveLength(0);
    await page.goto(planningUrl());
    await expect(coverageCell(page, "Client A", 4)).toContainText(
      "2 personnes disponibles",
    );
  });
});

test.describe("requêtes falsifiées", () => {
  test("Alice poste l'identifiant de Bob comme propriétaire → refus, rien d'écrit, refus journalisé", async ({
    page,
  }) => {
    const bob = userId("Bob");
    const alice = userId("Alice");
    const auditBefore = query(
      "select id from audit_log where action = 'authz.denied'",
    ).length;

    await login(page, "Alice");
    await declare(page, { type: "Congés", userId: bob });

    await expect(page.locator("p[role=alert]")).toHaveText("Action refusée.");
    expect(
      query(
        "select id from absences where user_id = ? and date = ?",
        bob,
        FRIDAY,
      ),
    ).toHaveLength(0);
    const denied = query<{
      actor_user_id: number;
      entity: string;
      entity_id: string;
    }>(
      "select actor_user_id, entity, entity_id from audit_log where action = 'authz.denied' order by id",
    );
    expect(denied).toHaveLength(auditBefore + 1);
    expect(denied.at(-1)).toEqual({
      actor_user_id: alice,
      entity: "absence:write",
      entity_id: String(bob),
    });
  });

  test("Alice ne peut pas supprimer l'absence de Bob en changeant l'id du formulaire", async ({
    page,
  }) => {
    const bobAbsence = query<{ id: number }>(
      "select id from absences where user_id = ? order by id",
      userId("Bob"),
    )[0]!.id;

    await login(page, "Alice");
    await page.goto("/absences");
    await page
      .locator('input[name="id"]')
      .first()
      .evaluate(
        (el, id) => ((el as HTMLInputElement).value = String(id)),
        bobAbsence,
      );
    await page
      .getByRole("button", { name: /Supprimer l'absence/ })
      .first()
      .click();

    await expect(page.locator("p[role=alert]")).toHaveText("Action refusée.");
    expect(
      query("select id from absences where id = ?", bobAbsence),
    ).toHaveLength(1);
  });
});

test.describe("administrateur", () => {
  test("choisit Bob dans la liste, déclare pour lui, puis supprime", async ({
    page,
  }) => {
    const bob = userId("Bob");
    await login(page, "Admin");
    await declare(page, { person: "Bob", type: "RTT" });
    await expect(page.getByRole("status")).toHaveText("Absence enregistrée.");
    expect(
      query(
        "select period from absences where user_id = ? and date = ?",
        bob,
        FRIDAY,
      ),
    ).toHaveLength(2);
    const del = page.getByRole("button", {
      name: `Supprimer l’absence de Bob, ${dayLong(FRIDAY)}`.replace("’", "'"),
    });
    expect(await del.count()).toBe(2);
    for (let n = 2; n > 0; n--) {
      await del.first().click();
      await expect(page.getByRole("status")).toHaveText("Absence supprimée.");
    }
    expect(
      query(
        "select id from absences where user_id = ? and date = ?",
        bob,
        FRIDAY,
      ),
    ).toHaveLength(0);
  });
});

test.describe("droits de lecture", () => {
  test("le visiteur n'a pas de formulaire de saisie", async ({ page }) => {
    await login(page, "Visiteur");
    await page.goto("/absences");
    await expect(page.getByText("lecture seule")).toBeVisible();
    await expect(page.getByRole("button", { name: "Enregistrer" })).toHaveCount(
      0,
    );
  });

  test("sans connexion, le planning renvoie vers la connexion", async ({
    page,
  }) => {
    await page.context().clearCookies();
    await page.goto(planningUrl());
    await expect(page).toHaveURL(/\/login$/);
  });
});

test.describe("accessibilité (axe), thèmes clair et sombre", () => {
  for (const theme of ["light", "dark"]) {
    test(`pages principales : aucune violation (${theme})`, async ({
      page,
    }) => {
      test.slow(); // huit pages passées à axe, dans un seul scénario
      await page.context().addCookies([
        {
          name: "planastre_theme",
          value: theme,
          domain: "127.0.0.1",
          path: "/",
        },
      ]);
      await page.goto("/login");
      await expectNoViolations(page);

      await login(page, "Alice");
      await page.goto(planningUrl());
      await expect(page.getByRole("table")).toBeVisible();
      await expectNoViolations(page);

      for (const url of [
        "/absences",
        "/",
        "/alertes",
        "/astreintes",
        `${planningUrl()}&vue=frise&plage=2s`,
        `${planningUrl()}&vue=frise&plage=90j`,
      ]) {
        await page.goto(url);
        await expectNoViolations(page);
      }
    });
  }

  for (const theme of ["light", "dark"]) {
    test(`calendrier et liste ouverts : aucune violation (${theme})`, async ({
      page,
    }) => {
      await page.context().addCookies([
        {
          name: "planastre_theme",
          value: theme,
          domain: "127.0.0.1",
          path: "/",
        },
      ]);
      await login(page, "Alice");
      await page.goto("/absences");
      await page.getByRole("button", { name: /^Période/ }).click();
      await expect(
        page.getByRole("dialog", { name: "Choisir la période" }),
      ).toBeVisible();
      await expectNoViolations(page, true);
      await page.keyboard.press("Escape");

      await page.getByLabel("Type", { exact: true }).click();
      await expect(page.getByRole("option").first()).toBeVisible();
      await expectNoViolations(page, true);
    });
  }

  test("le bouton de thème force le thème sombre", async ({ page }) => {
    await login(page, "Alice");
    await page.getByRole("button", { name: "Sombre" }).click();
    await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
  });
});

test.describe("téléphone", () => {
  test.use({ viewport: { width: 390, height: 844 }, hasTouch: true });

  test("vue liste au lieu de la grille, sans violation d'accessibilité", async ({
    page,
  }) => {
    await login(page, "Alice");
    await page.goto(planningUrl());
    await expect(page.getByRole("table")).toBeHidden();
    await expect(
      page.getByRole("heading", { name: /^lun\. \d+ /, level: 2 }).first(),
    ).toBeVisible();
    await expectNoViolations(page);
    for (const url of ["/", "/alertes", "/astreintes"]) {
      await page.goto(url);
      await expectNoViolations(page);
    }
    // La frise n'existe pas sur téléphone : la liste reste affichée (CLAUDE.md, Interface).
    await page.goto(`${planningUrl()}&vue=frise`);
    await expect(page.getByRole("table")).toBeHidden();
    await expect(
      page.getByRole("heading", { name: /^lun\. \d+ /, level: 2 }).first(),
    ).toBeVisible();
    await expectNoViolations(page);
  });
});
