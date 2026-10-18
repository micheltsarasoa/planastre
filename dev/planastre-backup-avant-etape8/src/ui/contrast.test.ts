import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { describe, expect, it } from "vitest";
import { contrastRatio } from "./contrast.ts";

// Les jetons sont lus dans le CSS réel : impossible de les changer sans repasser ce test.
const css = readFileSync(
  fileURLToPath(new URL("../app/globals.css", import.meta.url)),
  "utf8",
);
const TOKENS = new Map<string, { light: string; dark: string }>();
for (const m of css.matchAll(
  /--([\w-]+):\s*light-dark\(\s*(#[0-9a-f]{6})\s*,\s*(#[0-9a-f]{6})\s*\);/gi,
)) {
  TOKENS.set(m[1]!, { light: m[2]!, dark: m[3]! });
}

// [premier plan, arrière-plan, minimum, usage]. 4.5 = texte ; 3 = icône, contour, focus (WCAG 1.4.3 / 1.4.11).
const PAIRS: [string, string, number, string][] = [
  ["fg", "page", 4.5, "texte"],
  ["fg", "surface", 4.5, "texte sur panneau"],
  ["fg", "raised", 4.5, "texte sur carte"],
  ["muted", "page", 4.5, "texte secondaire"],
  ["muted", "surface", 4.5, "texte secondaire sur panneau"],
  ["muted", "raised", 4.5, "texte secondaire sur carte"],
  ["accent", "page", 4.5, "lien"],
  ["accent", "raised", 4.5, "lien sur carte"],
  ["accent", "accent-soft", 4.5, "entrée de navigation active"],
  ["fg", "accent-soft", 4.5, "pastille d'initiales"],
  ["accent-fg", "accent", 4.5, "bouton principal"],
  ["accent-fg", "accent-hover", 4.5, "bouton principal survolé"],
  ["line-strong", "page", 3, "contour de champ"],
  ["line-strong", "surface", 3, "contour sur panneau"],
  ["line-strong", "raised", 3, "contour sur carte"],
  ["ring", "page", 3, "anneau de focus"],
  ["ring", "surface", 3, "anneau de focus sur panneau"],
  ["ring", "raised", 3, "anneau de focus sur carte"],
  ["gap-fg", "gap-bg", 4.5, "texte « aucune personne »"],
  ["gap-solid", "gap-bg", 3, "icône « aucune personne »"],
  ["gap-solid", "page", 3, "pastille « aucune personne »"],
  ["gap-strong-fg", "gap-strong-bg", 4.5, "case « 0 » : chiffre et icône"],
  ["gap-strong-bg", "raised", 3, "case « 0 » sur la grille"],
  ["watch-fg", "watch-bg", 4.5, "texte « à surveiller »"],
  ["watch-solid", "watch-bg", 3, "icône « à surveiller »"],
  ["watch-solid", "page", 3, "pastille « à surveiller »"],
  ["ok-fg", "ok-bg", 4.5, "texte « couvert »"],
  ["ok-solid", "ok-bg", 3, "icône « couvert »"],
  ["ok-solid", "page", 3, "pastille « couvert »"],
  ["gap-fg", "raised", 4.5, "résumé « sans personne » de la frise"],
  ["watch-fg", "raised", 4.5, "résumé « à surveiller » de la frise"],
  ["watch-solid", "raised", 3, "case « une seule » de la frise"],
  ["level-1", "raised", 3, "pastille niveau 1"],
  ["level-2", "raised", 3, "pastille niveau 2"],
  ["level-3", "raised", 3, "pastille niveau 3"],
  ["absent-fg", "absent-bg", 4.5, "case « absent »"],
  ["absent-fg", "raised", 3, "case « absent » sur carte"],
  ["dev-fg", "dev-bg", 4.5, "bandeau développement"],
];

// line (bordure décorative) n'a pas d'exigence : l'information ne repose jamais sur elle.
const SANS_EXIGENCE = new Set(["line"]);

describe("jetons de couleur : contraste AA, thèmes clair et sombre", () => {
  it("le CSS déclare des jetons", () => {
    expect(TOKENS.size).toBeGreaterThan(20);
  });

  it("chaque jeton est couvert par au moins une paire (ou explicitement exempté)", () => {
    const used = new Set(PAIRS.flatMap(([a, b]) => [a, b]));
    const orphans = [...TOKENS.keys()].filter(
      (t) => !used.has(t) && !SANS_EXIGENCE.has(t),
    );
    expect(orphans).toEqual([]);
  });

  for (const mode of ["light", "dark"] as const) {
    describe(mode === "light" ? "thème clair" : "thème sombre", () => {
      it.each(PAIRS)("%s sur %s ≥ %s (%s)", (fg, bg, min) => {
        const a = TOKENS.get(fg);
        const b = TOKENS.get(bg);
        expect(a, `jeton --${fg} introuvable`).toBeDefined();
        expect(b, `jeton --${bg} introuvable`).toBeDefined();
        expect(contrastRatio(a![mode], b![mode])).toBeGreaterThanOrEqual(min);
      });
    });
  }
});

describe("contrastRatio", () => {
  it("noir sur blanc = 21, identique = 1", () => {
    expect(contrastRatio("#000000", "#ffffff")).toBeCloseTo(21, 5);
    expect(contrastRatio("#336699", "#336699")).toBeCloseTo(1, 5);
  });

  it("valeur de référence WCAG : #767676 sur blanc ≈ 4.54, symétrique", () => {
    expect(contrastRatio("#767676", "#ffffff")).toBeCloseTo(4.54, 2);
    expect(contrastRatio("#ffffff", "#767676")).toBeCloseTo(4.54, 2);
  });

  it("refuse une couleur mal formée", () => {
    expect(() => contrastRatio("#fff", "#000000")).toThrow();
  });
});
