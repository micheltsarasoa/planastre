import { expect, test, type Page } from "@playwright/test";
import { addDays } from "../src/lib/dates.ts";
import { dayFull, dayLong } from "../src/lib/format.ts";
import { declare, login, MONDAY, planningUrl } from "./helpers.ts";

// Les scénarios partagent une base (e2e/prepare-db.ts) : ils s'exécutent dans l'ordre.
test.describe.configure({ mode: "serial" });

const THURSDAY = addDays(MONDAY, 3);
// Motifs du seed (types d'absence) : ils ne doivent jamais atteindre un lecteur non autorisé.
const REASONS = /Congés|RTT|Mission|Maladie|SICK|LEAVE/;

const nav = (page: Page) =>
  page.getByRole("navigation", { name: "Navigation principale" });

/** Nombre affiché sur l'entrée « Alertes » de la navigation (0 si pas de pastille). */
async function navBadge(page: Page): Promise<number> {
  const text = await nav(page)
    .getByRole("link", { name: /^Alertes/ })
    .textContent();
  return Number(/\d+/.exec(text ?? "")?.[0] ?? 0);
}

test.describe("alertes (données du seed)", () => {
  test("lundi matin : Client A « 0 personne », pas d'alerte l'après-midi, explication correcte", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    await page.goto("/alertes");
    const monday = page.getByRole("region", { name: dayFull(MONDAY) });
    await expect(
      monday.getByRole("link", { name: /^0 personne Client A matin/ }),
    ).toBeVisible();
    await expect(
      monday.getByRole("link", { name: /Client A après-midi/ }),
    ).toHaveCount(0);

    const why = page.getByRole("complementary", {
      name: "Pourquoi cette alerte ?",
    });
    // La première alerte est ouverte par défaut ; on ouvre celle de Client A explicitement.
    await monday.getByRole("link", { name: /Client A matin/ }).click();
    await expect(why).toContainText(`Client A, ${dayFull(MONDAY)}, matin`);
    await expect(why).toContainText("Alice");
    await expect(why).toContainText("Bob");
    await expect(why).toContainText("Absent, matin");
    await expect(why).toContainText("Alice puis Bob disponibles");
  });

  test("un identifiant d'alerte falsifié ne casse rien (première alerte affichée)", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    for (const a of ["99999_2026-01-01_MORNING", "' OR 1=1 --", "../../x"]) {
      const res = await page.goto(`/alertes?a=${encodeURIComponent(a)}`);
      expect(res!.status()).toBe(200);
      await expect(
        page.getByRole("complementary", { name: "Pourquoi cette alerte ?" }),
      ).toBeVisible();
    }
  });
});

test.describe("astreintes (données du seed)", () => {
  test("lundi : Client A matin sans personne, après-midi Alice puis Bob", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    await page.goto("/astreintes");
    const row = page
      .getByRole("region", { name: "Client A" })
      .getByRole("row", {
        name: new RegExp(dayLong(MONDAY).replace(".", "\\.")),
      });
    await expect(row.getByRole("cell").nth(0)).toContainText("Aucune personne");
    await expect(row.getByRole("cell").nth(1)).toHaveText(
      /N1\s*Alice\s*N2\s*Bob/,
    );
  });

  test("Client C vendredi = fermeture, férié = fermé pour toutes les TMA", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    await page.goto("/astreintes");
    const c = page.getByRole("region", { name: "Client C" });
    await expect(
      c.getByRole("row", {
        name: new RegExp(dayLong(addDays(MONDAY, 4)).replace(".", "\\.")),
      }),
    ).toContainText("Fermé (TMA fermée)");
  });
});

test.describe("accueil « Mes alertes »", () => {
  test("Alice voit les trous de sa TMA et la couverture d'aujourd'hui", async ({
    page,
  }) => {
    await login(page, "Alice");
    await expect(
      page.getByRole("heading", { level: 1, name: /sans personne/ }),
    ).toBeVisible();
    await expect(
      page
        .getByRole("link", { name: /Dans \d+ jours?|Demain|Aujourd'hui/ })
        .first(),
    ).toBeVisible();
    await expect(
      page.getByRole("heading", { level: 2, name: /^Aujourd'hui/ }),
    ).toBeVisible();
  });
});

const FRISE = `${planningUrl()}&vue=frise&plage=2s`;

test.describe("frise de couverture (vue C)", () => {
  test("mêmes trous que la page Alertes, lundi matin ouvert avec son explication", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    await page.goto(FRISE);
    const gaps = page.getByRole("link", {
      name: /: aucune personne disponible/,
    });
    await expect(
      gaps.filter({ hasText: `Client A, ${dayFull(MONDAY)}, matin` }),
    ).toHaveCount(1);
    // Client A lundi après-midi : couvert, donc pas de lien.
    await expect(
      page.getByRole("link", {
        name: `Client A, ${dayFull(MONDAY)}, après-midi`,
        exact: false,
      }),
    ).toHaveCount(0);
    await expect(
      page.getByRole("link", {
        name: new RegExp(`Client C, ${dayFull(addDays(MONDAY, 2))}, .*aucune`),
      }),
    ).toHaveCount(2); // mercredi matin et après-midi
    await expect(
      page.getByRole("link", {
        name: new RegExp(
          `Client C, ${dayFull(THURSDAY)}, .*1 personne disponible`,
        ),
      }),
    ).toHaveCount(2);
    const inFrise = await gaps.count();

    // Même fenêtre (lundi → vendredi suivant) sur la page Alertes.
    await page.goto("/alertes");
    const hrefs = await page
      .locator('a[href^="/alertes?a="]')
      .filter({ hasText: /^0 personne/ })
      .evaluateAll((els) => els.map((e) => e.getAttribute("href") ?? ""));
    const last = addDays(MONDAY, 11);
    const inAlertes = hrefs.filter((h) => {
      const date = /_(\d{4}-\d{2}-\d{2})_/.exec(h)?.[1] ?? "";
      return date >= MONDAY && date <= last;
    }).length;
    expect(inFrise).toBe(inAlertes);
  });

  test("un clic sur une case ouvre « Pourquoi cette alerte ? » ; un identifiant falsifié ne casse rien", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    await page.goto(FRISE);
    await page
      .getByRole("link", {
        name: new RegExp(`Client C, ${dayFull(THURSDAY)}, matin`),
      })
      .click();
    const why = page.getByRole("complementary", {
      name: "Pourquoi cette alerte ?",
    });
    await expect(why).toContainText(`Client C, ${dayFull(THURSDAY)}, matin`);
    await expect(why).toContainText("Seule personne disponible : Gina");
    for (const a of ["99999_2026-01-01_MORNING", "' OR 1=1 --", "../../x"]) {
      const res = await page.goto(`${FRISE}&a=${encodeURIComponent(a)}`);
      expect(res!.status()).toBe(200);
      await expect(why).toBeVisible();
    }
  });

  test("90 jours : la plage s'étend, le panneau d'ensemble couvre 13 semaines", async ({
    page,
  }) => {
    await login(page, "Visiteur");
    await page.goto(`${planningUrl()}&vue=frise&plage=90j`);
    await expect(
      page.getByRole("heading", { level: 2, name: /^13 semaines/ }),
    ).toBeVisible();
    await expect(
      page.getByRole("region", { name: /Frise détaillée/ }),
    ).toBeVisible();
  });
});

test.describe("motifs d'absence masqués sur les pages de l'étape 7", () => {
  for (const viewer of ["Visiteur", "Bob"]) {
    test(`${viewer} : aucun motif d'Alice dans le HTML brut`, async ({
      page,
    }) => {
      await login(page, viewer);
      for (const url of ["/", "/alertes", "/astreintes", FRISE]) {
        const html = await (await page.goto(url))!.text();
        // Bob voit son propre motif (Congés, lundi matin) : on ne cherche que celui d'Alice.
        const re = viewer === "Bob" ? /RTT|Mission|Maladie|SICK/ : REASONS;
        expect(html, `${viewer} sur ${url}`).not.toMatch(re);
      }
    });
  }

  test("l'administrateur lit les motifs dans « Pourquoi cette alerte ? »", async ({
    page,
  }) => {
    await login(page, "Admin");
    await page.goto("/alertes");
    const monday = page.getByRole("region", { name: dayFull(MONDAY) });
    await monday.getByRole("link", { name: /Client A matin/ }).click();
    const why = page.getByRole("complementary", {
      name: "Pourquoi cette alerte ?",
    });
    await expect(why).toContainText("RTT, matin");
    await expect(why).toContainText("Congés, matin");
  });
});

test.describe("pastille « Alertes » de la navigation", () => {
  test("monte quand un trou apparaît, redescend quand il disparaît (sans recharger)", async ({
    page,
  }) => {
    await login(page, "Admin");
    const before = await navBadge(page);
    expect(before).toBeGreaterThan(0);

    // Emma est la seule personne de Client B jeudi matin : l'absorber crée un trou.
    await declare(page, { person: "Emma", type: "RTT", date: THURSDAY });
    await expect(page.getByRole("status")).toHaveText("Absence enregistrée.");
    await nav(page).getByRole("link", { name: "Planning" }).click(); // navigation côté client
    await expect(page).toHaveURL(/\/planning/);
    expect(await navBadge(page)).toBe(before + 1);

    await page.goto("/absences");
    const del = page.getByRole("button", {
      name: new RegExp(
        `Supprimer l.absence de Emma, ${dayLong(THURSDAY).replace(".", "\\.")}`,
      ),
    });
    for (let n = await del.count(); n > 0; n--) {
      await del.first().click();
      await expect(page.getByRole("status")).toHaveText("Absence supprimée.");
    }
    await nav(page).getByRole("link", { name: "Planning" }).click();
    await expect(page).toHaveURL(/\/planning/);
    expect(await navBadge(page)).toBe(before);
  });
});
