import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { createDb, migrateToLatest } from "../db/index.ts";
import { loadHorizon } from "../db/horizon.ts";
import type { DB } from "../db/schema.ts";
import { seed } from "../db/seed.ts";
import { loadSnapshot } from "../db/snapshot.ts";
import { dayOfWeek } from "../lib/dates.ts";
import {
  alertKey,
  buildAlerts,
  buildFrise,
  buildOnCall,
  HORIZON_DAYS,
  horizonDays,
  summarizeGaps,
  weekdays,
} from "./view.ts";

// Seed : lundi 19 oct. 2026 = jour 0 (voir src/db/seed.ts). « Aujourd'hui » = ce lundi.
const MONDAY = "2026-10-19";

let db: Kysely<DB>;
beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
  await seed(db, { monday: MONDAY });
});
afterEach(async () => {
  await db.destroy();
});

describe("horizonDays", () => {
  it("garde le lundi-vendredi des 90 jours (65 jours depuis un lundi)", () => {
    const days = horizonDays(MONDAY);
    expect(days).toHaveLength(65);
    expect(days[0]).toBe(MONDAY);
    expect(days.every((d) => ![0, 6].includes(dayOfWeek(d)))).toBe(true);
    expect(HORIZON_DAYS).toBe(90);
  });

  it("depuis un samedi, commence le lundi suivant", () => {
    expect(horizonDays("2026-10-17")[0]).toBe(MONDAY);
  });
});

describe("buildAlerts", () => {
  it("lundi matin : Client A est un trou, l'après-midi n'a aucune alerte", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    const alerts = buildAlerts(snapshot, days);
    const a = alerts.find(
      (x) =>
        x.tmaName === "Client A" && x.date === MONDAY && x.period === "MORNING",
    )!;
    expect(a.kind).toBe("gap");
    expect(a.available).toEqual([]);
    expect(a.unavailable.map((u) => [u.name, u.reason])).toEqual([
      ["Alice", "absent"],
      ["Bob", "absent"],
    ]);
    expect(
      alerts.some(
        (x) =>
          x.tmaName === "Client A" &&
          x.date === MONDAY &&
          x.period === "AFTERNOON",
      ),
    ).toBe(false);
  });

  it("Client C : mercredi = trou, jeudi = à surveiller (Gina), vendredi fermé = aucune alerte", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    const c = buildAlerts(snapshot, days).filter(
      (x) => x.tmaName === "Client C" && x.date <= "2026-10-23",
    );
    expect(c.map((x) => [x.date, x.period, x.kind])).toEqual([
      ["2026-10-21", "MORNING", "gap"],
      ["2026-10-21", "AFTERNOON", "gap"],
      ["2026-10-22", "MORNING", "watch"],
      ["2026-10-22", "AFTERNOON", "watch"],
    ]);
    expect(c[2]!.available.map((m) => m.name)).toEqual(["Gina"]);
  });

  it("tri : date, puis matin avant après-midi, puis TMA ; jamais de week-end ni de férié", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    const alerts = buildAlerts(snapshot, days);
    const order = alerts.map(
      (a) => `${a.date}|${a.period === "MORNING" ? 0 : 1}`,
    );
    expect(order).toEqual([...order].sort());
    expect(alerts.every((a) => ![0, 6].includes(dayOfWeek(a.date)))).toBe(true);
    expect(alerts.every((a) => a.date !== "2026-11-11")).toBe(true);
  });

  it("les clés d'alerte sont uniques", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    const keys = buildAlerts(snapshot, days).map(alertKey);
    expect(new Set(keys).size).toBe(keys.length);
  });
});

describe("summarizeGaps", () => {
  it("compte les demi-journées sans personne, regroupe matin + après-midi en « journée »", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    const s = summarizeGaps(buildAlerts(snapshot, days), "2026-10-23");
    // Client A lun. matin (1) + Client C mer. matin et après-midi (2).
    expect(s.chips.map((c) => [c.tmaName, c.date, c.moment])).toEqual([
      ["Client A", "2026-10-19", "matin"],
      ["Client C", "2026-10-21", "journée"],
    ]);
    expect(s.count).toBe(3);
    expect(s.tmaCount).toBe(2);
    expect(s.chips[0]!.absent).toEqual(["Alice", "Bob"]);
  });

  it("ne compte rien après la date limite", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    expect(summarizeGaps(buildAlerts(snapshot, days), "2026-10-18").count).toBe(
      0,
    );
  });
});

describe("weekdays", () => {
  it("garde le lundi-vendredi de la plage, sans dépasser sa longueur", () => {
    expect(weekdays(MONDAY, 14)).toHaveLength(10);
    expect(weekdays(MONDAY, 14).at(-1)).toBe("2026-10-30");
    expect(weekdays(MONDAY, 91)).toHaveLength(65);
  });
});

describe("buildFrise", () => {
  const clientOf = async (name: string, from = MONDAY, span = 14) => {
    const days = weekdays(from, span);
    const snapshot = await loadSnapshot(db, days[0]!, days.at(-1)!);
    return {
      days,
      snapshot,
      tma: buildFrise(snapshot, days).find((t) => t.name === name)!,
    };
  };

  it("Client A lundi : matin = trou (Alice et Bob absents), après-midi couvert", async () => {
    const { tma } = await clientOf("Client A");
    expect(tma.rows.map((r) => [r.name, r.level])).toEqual([
      ["Alice", 1],
      ["Bob", 2],
    ]);
    const [am, pm] = tma.days[0]!.halves;
    expect(am.pills.map((p) => p.state)).toEqual(["absent", "absent"]);
    expect(am.alertKey).toBe(`${tma.tmaId}_${MONDAY}_MORNING`);
    expect(pm.pills.map((p) => p.state)).toEqual(["available", "available"]);
    expect(pm.alertKey).toBeNull();
    expect(tma.days[0]!.state).toEqual({ state: "gap" });
  });

  it("Client C : mercredi = trou, jeudi = à surveiller, vendredi = fermé ; compteurs de la plage", async () => {
    const { tma } = await clientOf("Client C");
    const byDate = (d: string) => tma.days.find((x) => x.date === d)!;
    expect(byDate("2026-10-21").state).toEqual({ state: "gap" });
    expect(byDate("2026-10-22").state).toEqual({ state: "watch" });
    expect(byDate("2026-10-23").state).toEqual({
      state: "closed",
      reason: "closure",
    });
    expect(
      byDate("2026-10-23").halves[0].pills.every((p) => p.state === "none"),
    ).toBe(true);
    expect(tma.gaps).toBe(2);
    expect(tma.watches).toBe(2);
  });

  it("les rangées ne bougent pas : même longueur de pile chaque jour, personne non affectée = « none »", async () => {
    const { tma } = await clientOf("Client C", MONDAY, 91);
    for (const d of tma.days) {
      for (const h of d.halves) expect(h.pills).toHaveLength(tma.rows.length);
    }
  });

  it("mêmes trous que les alertes (vue A et vue C ne divergent jamais)", async () => {
    const days = weekdays(MONDAY, 91);
    const snapshot = await loadSnapshot(db, days[0]!, days.at(-1)!);
    const fromFrise = buildFrise(snapshot, days).flatMap((t) =>
      t.days.flatMap((d) =>
        d.halves.flatMap((h) => (h.alertKey ? [h.alertKey] : [])),
      ),
    );
    const fromAlerts = buildAlerts(snapshot, days).map(alertKey);
    expect(new Set(fromFrise)).toEqual(new Set(fromAlerts));
    expect(fromFrise).toHaveLength(fromAlerts.length);
  });
});

describe("buildOnCall", () => {
  it("lundi : matin vide, après-midi Alice puis Bob (ordre des niveaux)", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    const a = buildOnCall(snapshot, days).find((t) => t.name === "Client A")!;
    const [am, pm] = a.days[0]!.slots;
    expect(am).toMatchObject({ open: true, available: [] });
    expect(pm.open && pm.available.map((m) => [m.name, m.level])).toEqual([
      ["Alice", 1],
      ["Bob", 2],
    ]);
  });

  it("Client C vendredi = fermeture ; mercredi 11 nov. = férié pour toutes les TMA", async () => {
    const { days, snapshot } = await loadHorizon(db, MONDAY);
    const tmas = buildOnCall(snapshot, days);
    const c = tmas.find((t) => t.name === "Client C")!;
    expect(c.days.find((d) => d.date === "2026-10-23")!.slots[0]).toEqual({
      open: false,
      reason: "closure",
    });
    for (const t of tmas) {
      expect(t.days.find((d) => d.date === "2026-11-11")!.slots[0]).toEqual({
        open: false,
        reason: "holiday",
      });
    }
  });
});
