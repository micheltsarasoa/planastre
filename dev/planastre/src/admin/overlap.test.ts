import { describe, expect, it } from "vitest";
import { findOverlap, overlaps } from "./overlap.ts";

const range = (start: string, end: string | null) => ({ start, end });

describe("overlaps : bornes incluses, fin nulle = sans fin", () => {
  it("fin le 31/10 et début le 01/11 : pas de chevauchement", () => {
    expect(
      overlaps(range("2026-01-01", "2026-10-31"), range("2026-11-01", null)),
    ).toBe(false);
  });

  it("fin le 01/11 et début le 01/11 : chevauchement (bornes incluses)", () => {
    expect(
      overlaps(range("2026-01-01", "2026-11-01"), range("2026-11-01", null)),
    ).toBe(true);
  });

  it("une affectation sans fin bloque tout début ultérieur", () => {
    expect(
      overlaps(range("2026-01-01", null), range("2030-06-01", "2030-06-30")),
    ).toBe(true);
  });

  it("une affectation sans fin ne bloque pas une période terminée avant son début", () => {
    expect(
      overlaps(range("2026-06-01", null), range("2026-01-01", "2026-05-31")),
    ).toBe(false);
  });

  it("deux périodes sans fin se chevauchent toujours", () => {
    expect(overlaps(range("2026-01-01", null), range("2027-01-01", null))).toBe(
      true,
    );
  });

  it("une période incluse dans l'autre se chevauche, dans les deux sens", () => {
    const big = range("2026-01-01", "2026-12-31");
    const small = range("2026-03-01", "2026-03-31");
    expect(overlaps(big, small)).toBe(true);
    expect(overlaps(small, big)).toBe(true);
  });

  it("un seul jour commun suffit", () => {
    expect(
      overlaps(
        range("2026-01-01", "2026-01-10"),
        range("2026-01-10", "2026-01-20"),
      ),
    ).toBe(true);
  });
});

describe("findOverlap : première affectation en conflit, hors elle-même", () => {
  const existing = [
    { id: 1, start: "2026-01-01", end: "2026-06-30" },
    { id: 2, start: "2026-07-01", end: null },
  ];

  it("une nouvelle période libre ne trouve rien", () => {
    expect(
      findOverlap(existing, { start: "2025-01-01", end: "2025-12-31" }),
    ).toBeUndefined();
  });

  it("une nouvelle période chevauchante renvoie l'affectation en conflit", () => {
    expect(
      findOverlap(existing, { start: "2026-06-30", end: "2026-07-01" })?.id,
    ).toBe(1);
  });

  it("la mise à jour d'une affectation s'ignore elle-même", () => {
    expect(
      findOverlap(existing, { start: "2026-02-01", end: "2026-05-31" }, 1),
    ).toBeUndefined();
  });

  it("la mise à jour qui déborde sur la voisine est refusée", () => {
    expect(
      findOverlap(existing, { start: "2026-02-01", end: "2026-07-01" }, 1)?.id,
    ).toBe(2);
  });
});
