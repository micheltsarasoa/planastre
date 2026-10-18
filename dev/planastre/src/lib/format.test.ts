import { describe, expect, it } from "vitest";
import { dayLong, dayShort, rangeLabel } from "./format.ts";

describe("libellés de dates", () => {
  it("dayShort et dayLong", () => {
    expect(dayShort("2026-10-19")).toBe("Lun 19");
    expect(dayLong("2026-10-19")).toBe("lun. 19 oct.");
    expect(dayLong("2026-02-28")).toBe("sam. 28 févr.");
  });

  it("rangeLabel : même mois, mois différents, années différentes", () => {
    expect(rangeLabel("2026-10-19", "2026-10-30")).toBe("19 – 30 octobre 2026");
    expect(rangeLabel("2026-10-26", "2026-11-06")).toBe(
      "26 octobre – 6 novembre 2026",
    );
    expect(rangeLabel("2026-12-28", "2027-01-08")).toBe(
      "28 décembre 2026 – 8 janvier 2027",
    );
  });
});
