import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { audit } from "./audit.ts";
import { createDb, migrateToLatest } from "./index.ts";
import type { DB } from "./schema.ts";
import { seed } from "./seed.ts";
import { findUser, listLoginUsers } from "./users.ts";

let db: Kysely<DB>;
beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
  await seed(db, { monday: "2026-10-19" });
});
afterEach(async () => {
  await db.destroy();
});

describe("audit_log", () => {
  it("enregistre qui, quoi, sur quelle ligne, avec un horodatage UTC", async () => {
    const alice = (await listLoginUsers(db)).find((u) => u.name === "Alice")!;
    await audit(db, {
      actorId: alice.id,
      action: "absence.create",
      entity: "absence",
      entityId: 7,
    });
    const rows = await db.selectFrom("audit_log").selectAll().execute();
    expect(rows).toHaveLength(1);
    expect(rows[0]).toMatchObject({
      actor_user_id: alice.id,
      action: "absence.create",
      entity: "absence",
      entity_id: "7",
    });
    expect(rows[0]!.at).toMatch(/^\d{4}-\d{2}-\d{2}T.*Z$/);
  });

  it("accepte un acteur inconnu (tentative anonyme refusée)", async () => {
    await audit(db, { actorId: null, action: "authz.denied", entity: "x" });
    const [row] = await db.selectFrom("audit_log").selectAll().execute();
    expect(row).toMatchObject({ actor_user_id: null, entity_id: null });
  });

  it("n'a aucune colonne pour le type ou le motif d'absence", async () => {
    await audit(db, { actorId: null, action: "a", entity: "absence" });
    const [row] = await db.selectFrom("audit_log").selectAll().execute();
    expect(Object.keys(row!).sort()).toEqual(
      ["action", "actor_user_id", "at", "entity", "entity_id", "id"].sort(),
    );
  });
});

describe("users", () => {
  it("le faux login ne propose que les comptes actifs", async () => {
    await db
      .updateTable("users")
      .set({ active: 0 })
      .where("name", "=", "Bob")
      .execute();
    const names = (await listLoginUsers(db)).map((u) => u.name);
    expect(names).toContain("Alice");
    expect(names).not.toContain("Bob");
  });

  it("findUser rend le rôle et l'état actif, ou null", async () => {
    const admin = (await listLoginUsers(db)).find((u) => u.name === "Admin")!;
    expect(await findUser(db, admin.id)).toEqual({
      id: admin.id,
      name: "Admin",
      role: "ADMIN",
      active: true,
    });
    expect(await findUser(db, 99999)).toBeNull();
  });
});
