import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { ForbiddenError } from "../auth/guard.ts";
import { couverture } from "../coverage/coverage.ts";
import { createDb, migrateToLatest } from "../db/index.ts";
import type { DB } from "../db/schema.ts";
import { seed } from "../db/seed.ts";
import { loadSnapshot } from "../db/snapshot.ts";
import { listLoginUsers, type UserRow } from "../db/users.ts";
import {
  addClosures,
  addHoliday,
  createAssignment,
  createTma,
  createUser,
  deleteAssignment,
  deleteClosure,
  deleteHoliday,
  renameTma,
  updateAssignment,
  updateUser,
} from "./service.ts";

// Semaine du seed : lundi 19 oct. 2026. Client A : Alice N1 et Bob N2, affectées depuis
// le 19/10/2025 sans fin. Client C fermée le vendredi 23/10.
let db: Kysely<DB>;
let alice: UserRow, bob: UserRow, admin: UserRow, visitor: UserRow;
let tmaA: number, tmaB: number;

const MONDAY = "2026-10-19";

const rows = async () => ({
  users: await db.selectFrom("users").selectAll().orderBy("id").execute(),
  tma: await db.selectFrom("tma").selectAll().orderBy("id").execute(),
  assignments: await db
    .selectFrom("assignments")
    .selectAll()
    .orderBy("id")
    .execute(),
  closures: await db.selectFrom("closures").selectAll().orderBy("id").execute(),
  holidays: await db
    .selectFrom("holidays")
    .selectAll()
    .orderBy("date")
    .execute(),
});
const auditRows = () => db.selectFrom("audit_log").selectAll().execute();

const idOfTma = async (name: string) =>
  (
    await db
      .selectFrom("tma")
      .select("id")
      .where("name", "=", name)
      .executeTakeFirstOrThrow()
  ).id;
const assignmentId = async (userId: number, tmaId: number) =>
  (
    await db
      .selectFrom("assignments")
      .select("id")
      .where("user_id", "=", userId)
      .where("tma_id", "=", tmaId)
      .executeTakeFirstOrThrow()
  ).id;

beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
  await seed(db, { monday: MONDAY });
  const users = await listLoginUsers(db);
  const by = (n: string) => users.find((u) => u.name === n)!;
  [alice, bob, admin, visitor] = [
    by("Alice"),
    by("Bob"),
    by("Admin"),
    by("Visiteur"),
  ];
  tmaA = await idOfTma("Client A");
  tmaB = await idOfTma("Client B");
});
afterEach(async () => {
  await db.destroy();
});

describe("droits : toute écriture d'administration refuse hors administrateur", () => {
  // Une entrée valide par fonction : seul le droit doit faire échouer l'appel.
  const calls: [string, (actor: UserRow | null) => Promise<unknown>][] = [
    [
      "createUser",
      (a) =>
        createUser(db, a, {
          name: "Zoé",
          email: "zoe@example.test",
          role: "USER",
        }),
    ],
    [
      "updateUser",
      (a) =>
        updateUser(db, a, {
          id: bob.id,
          name: "Robert",
          role: "ADMIN",
          active: "1",
        }),
    ],
    ["createTma", (a) => createTma(db, a, { name: "Client Z" })],
    ["renameTma", (a) => renameTma(db, a, { id: tmaA, name: "Client Zed" })],
    [
      "createAssignment",
      (a) =>
        createAssignment(db, a, {
          userId: alice.id,
          tmaId: tmaB,
          level: 1,
          start: "2026-01-01",
          end: "",
        }),
    ],
    [
      "updateAssignment",
      async (a) =>
        updateAssignment(db, a, {
          id: await assignmentId(alice.id, tmaA),
          level: 3,
          start: "2025-10-19",
          end: "",
        }),
    ],
    [
      "deleteAssignment",
      async (a) =>
        deleteAssignment(db, a, { id: await assignmentId(alice.id, tmaA) }),
    ],
    [
      "addClosures",
      (a) => addClosures(db, a, { tmaId: tmaA, from: MONDAY, to: MONDAY }),
    ],
    ["deleteClosure", (a) => deleteClosure(db, a, { id: 1 })],
    [
      "addHoliday",
      (a) => addHoliday(db, a, { date: "2028-01-01", label: "Jour de l'an" }),
    ],
    ["deleteHoliday", (a) => deleteHoliday(db, a, { date: "2026-11-11" })],
  ];

  const denied: [string, () => UserRow | null][] = [
    ["Alice (utilisateur)", () => alice],
    ["le visiteur", () => visitor],
    ["personne (non connecté)", () => null],
  ];

  for (const [fn, call] of calls) {
    for (const [who, actor] of denied) {
      it(`${fn} par ${who} → refus, aucune ligne modifiée, authz.denied journalisé`, async () => {
        const who_ = actor();
        const before = await rows();
        await expect(call(who_)).rejects.toBeInstanceOf(ForbiddenError);
        expect(await rows()).toEqual(before);
        const log = await auditRows();
        expect(log).toHaveLength(1);
        expect(log[0]).toMatchObject({
          actor_user_id: who_?.id ?? null,
          action: "authz.denied",
          entity: "admin:manage",
        });
      });
    }

    it(`${fn} par un administrateur désactivé → refus`, async () => {
      const before = await rows();
      await expect(call({ ...admin, active: false })).rejects.toBeInstanceOf(
        ForbiddenError,
      );
      expect(await rows()).toEqual(before);
    });
  }

  it("l'identité vient de l'acteur, pas du formulaire : un `actorId` posté est ignoré", async () => {
    await expect(
      createTma(db, alice, {
        name: "Client Z",
        actorId: admin.id,
        role: "ADMIN",
      }),
    ).rejects.toBeInstanceOf(ForbiddenError);
  });
});

describe("utilisateurs", () => {
  it("création : e-mail mis en minuscules, audit sans e-mail", async () => {
    const out = await createUser(db, admin, {
      name: "Zoé",
      email: "  Zoe@Example.TEST ",
      role: "USER",
    });
    expect(out).toEqual({ ok: true });
    const zoe = await db
      .selectFrom("users")
      .selectAll()
      .where("name", "=", "Zoé")
      .executeTakeFirstOrThrow();
    expect(zoe).toMatchObject({
      email: "zoe@example.test",
      role: "USER",
      active: 1,
      external_id: null,
    });
    const log = await auditRows();
    expect(log).toHaveLength(1);
    expect(log[0]).toMatchObject({
      actor_user_id: admin.id,
      action: "user.create",
      entity: "user",
      entity_id: String(zoe.id),
    });
    expect(JSON.stringify(log)).not.toMatch(/zoe@/i);
  });

  it("e-mail déjà pris (sans tenir compte de la casse) → duplicate", async () => {
    expect(
      await createUser(db, admin, {
        name: "Autre Alice",
        email: "ALICE@example.test",
        role: "USER",
      }),
    ).toEqual({ ok: false, error: "duplicate" });
  });

  it.each([
    ["e-mail invalide", { name: "Zoé", email: "pas-un-mail", role: "USER" }],
    ["nom vide", { name: "  ", email: "z@example.test", role: "USER" }],
    ["rôle inconnu", { name: "Zoé", email: "z@example.test", role: "ROOT" }],
    [
      "nom trop long",
      { name: "x".repeat(101), email: "z@example.test", role: "USER" },
    ],
  ])("%s → invalid, aucune ligne", async (_label, raw) => {
    const before = await rows();
    expect(await createUser(db, admin, raw)).toEqual({
      ok: false,
      error: "invalid",
    });
    expect(await rows()).toEqual(before);
  });

  it("modification : nom, rôle, désactivation d'un autre utilisateur", async () => {
    expect(
      await updateUser(db, admin, {
        id: bob.id,
        name: "Robert",
        role: "USER",
      }),
    ).toEqual({ ok: true }); // case « active » absente = désactivé
    const row = await db
      .selectFrom("users")
      .selectAll()
      .where("id", "=", bob.id)
      .executeTakeFirstOrThrow();
    expect(row).toMatchObject({
      name: "Robert",
      role: "USER",
      active: 0,
      email: "bob@example.test", // l'e-mail ne change pas
    });
    expect((await auditRows())[0]).toMatchObject({
      action: "user.update",
      entity_id: String(bob.id),
    });
  });

  it("un administrateur ne se rétrograde ni ne se désactive lui-même", async () => {
    const before = await rows();
    expect(
      await updateUser(db, admin, {
        id: admin.id,
        name: "Admin",
        role: "USER",
        active: "1",
      }),
    ).toEqual({ ok: false, error: "self" });
    expect(
      await updateUser(db, admin, {
        id: admin.id,
        name: "Admin",
        role: "ADMIN",
      }),
    ).toEqual({ ok: false, error: "self" });
    expect(await rows()).toEqual(before);
  });

  it("un administrateur peut se renommer (rôle et activité inchangés)", async () => {
    expect(
      await updateUser(db, admin, {
        id: admin.id,
        name: "Admin général",
        role: "ADMIN",
        active: "1",
      }),
    ).toEqual({ ok: true });
  });

  it("utilisateur inconnu → not_found", async () => {
    expect(
      await updateUser(db, admin, {
        id: 9999,
        name: "Ghost",
        role: "USER",
        active: "1",
      }),
    ).toEqual({ ok: false, error: "not_found" });
  });
});

describe("TMA", () => {
  it("création et renommage, audit par identifiant", async () => {
    const created = await createTma(db, admin, { name: "  Client D " });
    const d = await idOfTma("Client D");
    expect(created).toEqual({ ok: true, id: d });
    expect(await renameTma(db, admin, { id: d, name: "Client Delta" })).toEqual(
      { ok: true },
    );
    expect(await idOfTma("Client Delta")).toBe(d);
    expect((await auditRows()).map((r) => [r.action, r.entity_id])).toEqual([
      ["tma.create", String(d)],
      ["tma.rename", String(d)],
    ]);
  });

  it("nom déjà pris, sans tenir compte de la casse → duplicate", async () => {
    expect(await createTma(db, admin, { name: "client a" })).toEqual({
      ok: false,
      error: "duplicate",
    });
    expect(await renameTma(db, admin, { id: tmaB, name: "CLIENT A" })).toEqual({
      ok: false,
      error: "duplicate",
    });
  });

  it("renommer une TMA avec son propre nom (autre casse) est permis", async () => {
    expect(await renameTma(db, admin, { id: tmaA, name: "client a" })).toEqual({
      ok: true,
    });
  });

  it("nom vide → invalid ; TMA inconnue → not_found", async () => {
    expect(await createTma(db, admin, { name: "" })).toEqual({
      ok: false,
      error: "invalid",
    });
    expect(await renameTma(db, admin, { id: 9999, name: "X" })).toEqual({
      ok: false,
      error: "not_found",
    });
  });
});

describe("affectations : dates, chevauchement, droit d'être affecté", () => {
  const assign = (over: Record<string, unknown> = {}) =>
    createAssignment(db, admin, {
      userId: alice.id,
      tmaId: tmaA,
      level: 1,
      start: "2025-01-01",
      end: "2025-10-18",
      ...over,
    });

  it("une personne dans une autre TMA, même période : permis", async () => {
    expect(await assign({ tmaId: tmaB, start: "2026-10-01", end: "" })).toEqual(
      { ok: true },
    );
    expect((await auditRows())[0]).toMatchObject({
      action: "assignment.create",
      entity_id: `${alice.id}:${tmaB}`,
    });
  });

  it("la veille du début de l'affectation en cours : permis (fin 18/10, début 19/10)", async () => {
    expect(await assign()).toEqual({ ok: true });
  });

  it("fin le jour du début de l'affectation en cours (bornes incluses) → overlap", async () => {
    const before = await rows();
    expect(await assign({ end: "2025-10-19" })).toEqual({
      ok: false,
      error: "overlap",
    });
    expect(await rows()).toEqual(before);
  });

  it("la même personne dans la même TMA, nouvelle période sans fin → overlap", async () => {
    expect(await assign({ start: "2030-01-01", end: "" })).toEqual({
      ok: false,
      error: "overlap",
    });
  });

  it("niveau 0, fin avant début, date impossible, année absurde → invalid", async () => {
    for (const over of [
      { level: 0 },
      { start: "2026-05-02", end: "2026-05-01" },
      { start: "2026-02-30", end: "" },
      { start: "0202-01-01", end: "" },
      { level: "abc" },
    ]) {
      expect(await assign(over)).toEqual({ ok: false, error: "invalid" });
    }
  });

  it("administrateur, visiteur ou personne désactivée ne sont pas affectables", async () => {
    await db
      .updateTable("users")
      .set({ active: 0 })
      .where("id", "=", bob.id)
      .execute();
    for (const userId of [admin.id, visitor.id, bob.id]) {
      expect(await assign({ userId, tmaId: tmaB, end: "" })).toEqual({
        ok: false,
        error: "not_assignable",
      });
    }
  });

  it("personne ou TMA inconnue", async () => {
    expect(await assign({ userId: 9999, tmaId: tmaB })).toEqual({
      ok: false,
      error: "not_assignable",
    });
    expect(await assign({ tmaId: 9999 })).toEqual({
      ok: false,
      error: "not_found",
    });
  });

  it("modification du niveau de l'affectation sans fin : elle ne s'oppose pas à elle-même", async () => {
    const id = await assignmentId(alice.id, tmaA);
    expect(
      await updateAssignment(db, admin, {
        id,
        level: 3,
        start: "2025-10-19",
        end: "",
      }),
    ).toEqual({ ok: true });
    const row = await db
      .selectFrom("assignments")
      .select("level")
      .where("id", "=", id)
      .executeTakeFirstOrThrow();
    expect(row.level).toBe(3);
  });

  it("prolonger une période passée jusqu'au début de la suivante → overlap, rien ne change", async () => {
    await assign(); // 01/01/2025 → 18/10/2025
    const past = (
      await db
        .selectFrom("assignments")
        .select("id")
        .where("user_id", "=", alice.id)
        .where("tma_id", "=", tmaA)
        .where("start_date", "=", "2025-01-01")
        .executeTakeFirstOrThrow()
    ).id;
    const before = await rows();
    expect(
      await updateAssignment(db, admin, {
        id: past,
        level: 1,
        start: "2025-01-01",
        end: "2025-10-19",
      }),
    ).toEqual({ ok: false, error: "overlap" });
    expect(await rows()).toEqual(before);
    expect(
      await updateAssignment(db, admin, {
        id: past,
        level: 1,
        start: "2025-01-01",
        end: "2025-10-18",
      }),
    ).toEqual({ ok: true });
  });

  it("affectation inconnue → not_found ; suppression", async () => {
    expect(
      await updateAssignment(db, admin, {
        id: 9999,
        level: 1,
        start: "2026-01-01",
        end: "",
      }),
    ).toEqual({ ok: false, error: "not_found" });
    expect(await deleteAssignment(db, admin, { id: 9999 })).toEqual({
      ok: false,
      error: "not_found",
    });
    const id = await assignmentId(bob.id, tmaA);
    expect(await deleteAssignment(db, admin, { id })).toEqual({ ok: true });
    expect(
      await db
        .selectFrom("assignments")
        .select("id")
        .where("id", "=", id)
        .execute(),
    ).toEqual([]);
  });

  it("terminer l'affectation d'Alice fait de Bob la seule personne disponible (couverture unique)", async () => {
    const id = await assignmentId(alice.id, tmaA);
    await updateAssignment(db, admin, {
      id,
      level: 1,
      start: "2025-10-19",
      end: "2026-10-18", // veille du lundi du seed
    });
    const snapshot = await loadSnapshot(db, MONDAY, MONDAY);
    const c = couverture(snapshot, MONDAY, "AFTERNOON", tmaA);
    expect(c).toMatchObject({ open: true });
    expect(c.open && c.available.map((p) => p.name)).toEqual(["Bob"]);
  });
});

describe("fermetures", () => {
  it("une plage lundi → dimanche ferme cinq jours ouvrés, audit sur la TMA", async () => {
    expect(
      await addClosures(db, admin, {
        tmaId: tmaA,
        from: MONDAY,
        to: "2026-10-25",
      }),
    ).toEqual({ ok: true });
    const dates = await db
      .selectFrom("closures")
      .select("date")
      .where("tma_id", "=", tmaA)
      .orderBy("date")
      .execute();
    expect(dates.map((d) => d.date)).toEqual([
      "2026-10-19",
      "2026-10-20",
      "2026-10-21",
      "2026-10-22",
      "2026-10-23",
    ]);
    expect((await auditRows())[0]).toMatchObject({
      action: "closure.create",
      entity: "tma",
      entity_id: String(tmaA),
    });
  });

  it("la fermeture reste prise en compte par la couverture (une seule fonction)", async () => {
    await addClosures(db, admin, { tmaId: tmaA, from: MONDAY, to: MONDAY });
    const c = couverture(
      await loadSnapshot(db, MONDAY, MONDAY),
      MONDAY,
      "AFTERNOON",
      tmaA,
    );
    expect(c).toEqual({ open: false, reason: "closure" });
  });

  it("jours déjà fermés ignorés ; rien de nouveau → duplicate", async () => {
    const tmaC = await idOfTma("Client C"); // déjà fermée le vendredi 23/10
    expect(
      await addClosures(db, admin, {
        tmaId: tmaC,
        from: "2026-10-22",
        to: "2026-10-23",
      }),
    ).toEqual({ ok: true });
    expect(
      await db
        .selectFrom("closures")
        .select("date")
        .where("tma_id", "=", tmaC)
        .execute(),
    ).toHaveLength(2);
    expect(
      await addClosures(db, admin, {
        tmaId: tmaC,
        from: "2026-10-22",
        to: "2026-10-23",
      }),
    ).toEqual({ ok: false, error: "duplicate" });
  });

  it("week-end seul, fin avant début, plus d'un an, TMA inconnue", async () => {
    const bad = (over: Record<string, unknown>) =>
      addClosures(db, admin, {
        tmaId: tmaA,
        from: MONDAY,
        to: MONDAY,
        ...over,
      });
    expect(await bad({ from: "2026-10-24", to: "2026-10-25" })).toEqual({
      ok: false,
      error: "invalid",
    });
    expect(await bad({ from: "2026-10-20", to: "2026-10-19" })).toEqual({
      ok: false,
      error: "invalid",
    });
    expect(await bad({ to: "2028-01-01" })).toEqual({
      ok: false,
      error: "invalid",
    });
    expect(await bad({ tmaId: 9999 })).toEqual({
      ok: false,
      error: "not_found",
    });
  });

  it("suppression d'une fermeture ; inconnue → not_found", async () => {
    const closure = await db
      .selectFrom("closures")
      .select("id")
      .executeTakeFirstOrThrow();
    expect(await deleteClosure(db, admin, { id: closure.id })).toEqual({
      ok: true,
    });
    expect(await deleteClosure(db, admin, { id: closure.id })).toEqual({
      ok: false,
      error: "not_found",
    });
  });
});

describe("jours fériés", () => {
  it("ajout, doublon, suppression", async () => {
    expect(
      await addHoliday(db, admin, {
        date: "2028-01-01",
        label: " Jour de l'an ",
      }),
    ).toEqual({ ok: true });
    const row = await db
      .selectFrom("holidays")
      .selectAll()
      .where("date", "=", "2028-01-01")
      .executeTakeFirstOrThrow();
    expect(row.label).toBe("Jour de l'an");
    expect(
      await addHoliday(db, admin, { date: "2028-01-01", label: "Autre" }),
    ).toEqual({ ok: false, error: "duplicate" });
    expect(await deleteHoliday(db, admin, { date: "2028-01-01" })).toEqual({
      ok: true,
    });
    expect(await deleteHoliday(db, admin, { date: "2028-01-01" })).toEqual({
      ok: false,
      error: "not_found",
    });
    expect((await auditRows()).map((r) => [r.action, r.entity_id])).toEqual([
      ["holiday.create", "2028-01-01"],
      ["holiday.delete", "2028-01-01"],
    ]);
  });

  it("date impossible, libellé vide → invalid", async () => {
    expect(
      await addHoliday(db, admin, { date: "2028-13-01", label: "X" }),
    ).toEqual({ ok: false, error: "invalid" });
    expect(
      await addHoliday(db, admin, { date: "2028-01-01", label: " " }),
    ).toEqual({ ok: false, error: "invalid" });
  });

  it("un libellé accentué fait l'aller-retour (UTF-8)", async () => {
    await addHoliday(db, admin, {
      date: "2028-04-17",
      label: "Lundi de Pâques",
    });
    const row = await db
      .selectFrom("holidays")
      .select("label")
      .where("date", "=", "2028-04-17")
      .executeTakeFirstOrThrow();
    expect(row.label).toBe("Lundi de Pâques");
  });
});
