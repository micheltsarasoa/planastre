import { describe, expect, it } from "vitest";
import {
  addDays,
  dayOfWeek,
  daysBetween,
  isIsoDate,
  isoToLocalNoon,
  localToIso,
  isWeekend,
  mondayOf,
  nextRange,
  nextMonday,
  todayParis,
} from "./dates";

describe("mondayOf, isIsoDate, daysBetween", () => {
  it("mondayOf : tout jour de la semaine renvoie son lundi, dimanche inclus", () => {
    for (const d of ["2026-10-19", "2026-10-21", "2026-10-24", "2026-10-25"]) {
      expect(mondayOf(d)).toBe("2026-10-19");
    }
    expect(mondayOf("2026-10-26")).toBe("2026-10-26");
  });

  it("isIsoDate : accepte une vraie date, refuse le reste sans lever", () => {
    expect(isIsoDate("2028-02-29")).toBe(true);
    expect(isIsoDate("2026-02-29")).toBe(false);
    expect(isIsoDate("23/10/2026")).toBe(false);
    expect(isIsoDate("")).toBe(false);
  });

  it("daysBetween : signé, à travers un changement d'heure", () => {
    expect(daysBetween("2026-10-19", "2026-10-19")).toBe(0);
    expect(daysBetween("2026-10-19", "2026-11-02")).toBe(14);
    expect(daysBetween("2026-10-30", "2026-10-24")).toBe(-6);
  });
});

describe("dates métier", () => {
  it("ajoute des jours à travers fin de mois, d'année et année bissextile", () => {
    expect(addDays("2026-10-31", 1)).toBe("2026-11-01");
    expect(addDays("2026-12-31", 1)).toBe("2027-01-01");
    expect(addDays("2028-02-28", 1)).toBe("2028-02-29");
    expect(addDays("2026-10-19", -1)).toBe("2026-10-18");
  });

  it("refuse les dates qui n'existent pas", () => {
    expect(() => addDays("2026-02-30", 1)).toThrow();
    expect(() => addDays("2026-13-01", 1)).toThrow();
    expect(() => addDays("19/10/2026", 1)).toThrow();
  });

  it("reconnaît les week-ends", () => {
    expect(dayOfWeek("2026-10-19")).toBe(1); // lundi
    expect(isWeekend("2026-10-17")).toBe(true); // samedi
    expect(isWeekend("2026-10-18")).toBe(true); // dimanche
    expect(isWeekend("2026-10-19")).toBe(false);
  });

  it("trouve le lundi suivant, ou le jour même s'il est lundi", () => {
    expect(nextMonday("2026-10-19")).toBe("2026-10-19");
    expect(nextMonday("2026-10-15")).toBe("2026-10-19"); // jeudi
    expect(nextMonday("2026-10-18")).toBe("2026-10-19"); // dimanche
  });

  it("calcule 'aujourd'hui' à Paris, pas en UTC", () => {
    // 22h30 UTC en octobre = 00h30 à Paris (heure d'été) : déjà le lendemain
    expect(todayParis(new Date("2026-10-14T22:30:00Z"))).toBe("2026-10-15");
    // 23h30 UTC le 31 décembre = 00h30 à Paris (heure d'hiver) : déjà 2027
    expect(todayParis(new Date("2026-12-31T23:30:00Z"))).toBe("2027-01-01");
  });
});

describe("isoToLocalNoon / localToIso (widgets de calendrier)", () => {
  it.each([
    "2026-03-29", // passage à l’heure d’été
    "2026-10-25", // passage à l’heure d’hiver
    "2026-12-31",
    "2027-01-01",
    "2028-02-29",
  ])("aller-retour sans décalage : %s", (iso) => {
    expect(localToIso(isoToLocalNoon(iso))).toBe(iso);
  });

  it("refuse une date inexistante", () => {
    expect(() => isoToLocalNoon("2026-02-30")).toThrow();
  });
});

describe("nextRange (sélecteur de période)", () => {
  it("un premier clic démarre la période, un second la termine", () => {
    const first = nextRange({ from: null, to: null }, "2026-10-23");
    expect(first).toEqual({ from: "2026-10-23", to: null });
    expect(nextRange(first, "2026-10-30")).toEqual({
      from: "2026-10-23",
      to: "2026-10-30",
    });
  });

  it("un second clic avant le premier échange les bornes", () => {
    expect(nextRange({ from: "2026-10-23", to: null }, "2026-10-20")).toEqual({
      from: "2026-10-20",
      to: "2026-10-23",
    });
  });

  it("un clic sur le même jour donne une période d un jour", () => {
    expect(nextRange({ from: "2026-10-23", to: null }, "2026-10-23")).toEqual({
      from: "2026-10-23",
      to: "2026-10-23",
    });
  });

  it("un clic sur une période complète en démarre une nouvelle, sans l étendre", () => {
    expect(
      nextRange({ from: "2026-10-15", to: "2026-10-15" }, "2026-10-23"),
    ).toEqual({ from: "2026-10-23", to: null });
    expect(
      nextRange({ from: "2026-10-15", to: "2026-10-20" }, "2026-10-10"),
    ).toEqual({ from: "2026-10-10", to: null });
  });
});
