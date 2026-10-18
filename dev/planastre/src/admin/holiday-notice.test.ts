import { describe, expect, it } from "vitest";
import { missingHolidayYear } from "./holiday-notice.ts";

describe("missingHolidayYear : fériés de l'année suivante absents (Q8)", () => {
  it("aucun férié en 2027 en octobre 2026 : on signale 2027", () => {
    expect(missingHolidayYear(["2026-12-25"], "2026-10-15")).toBe(2027);
  });

  it("au moins un férié en 2027 : rien à signaler", () => {
    expect(missingHolidayYear(["2027-01-01"], "2026-10-15")).toBeNull();
  });

  it("base sans aucun férié : on signale l'année suivante", () => {
    expect(missingHolidayYear([], "2026-10-15")).toBe(2027);
  });

  it("le 1er janvier, l'année suivante devient la nouvelle année à vérifier", () => {
    expect(missingHolidayYear(["2026-12-25", "2027-12-25"], "2027-01-01")).toBe(
      2028,
    );
  });

  it("le 31 décembre, on vérifie encore l'année qui commence le lendemain", () => {
    expect(missingHolidayYear(["2027-01-01"], "2026-12-31")).toBeNull();
  });

  it("des fériés d'autres années ne comptent pas", () => {
    expect(missingHolidayYear(["2026-05-01", "2029-05-01"], "2026-10-15")).toBe(
      2027,
    );
  });
});
