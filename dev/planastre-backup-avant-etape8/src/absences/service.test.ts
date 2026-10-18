import type { Kysely } from "kysely";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import { ForbiddenError } from "../auth/guard.ts";
import { createDb, migrateToLatest } from "../db/index.ts";
import type { DB } from "../db/schema.ts";
import { seed } from "../db/seed.ts";
import { listLoginUsers, type UserRow } from "../db/users.ts";
import { ABSENCE_TYPES } from "./labels.ts";
import { declareAbsence, removeAbsence } from "./service.ts";

// Semaine du seed : lundi 19 oct. 2026. Alice : RTT lundi matin ; congés mar. 27 – jeu. 29.
let db: Kysely<DB>;
let alice: UserRow, bob: UserRow, admin: UserRow, visitor: UserRow;

const absenceCount = async (userId?: number) => {
  let q = db.selectFrom("absences").select(db.fn.countAll<number>().as("n"));
  if (userId !== undefined) q = q.where("user_id", "=", userId);
  return Number((await q.executeTakeFirstOrThrow()).n);
};
const auditRows = () => db.selectFrom("audit_log").selectAll().execute();
const declare = (actor: UserRow | null, over: Record<string, unknown> = {}) =>
  declareAbsence(db, actor, {
    userId: alice.id,
    from: "2026-10-23",
    to: "2026-10-23",
    moment: "FULL",
    type: "SICK",
    comment: "Rendez-vous médical",
    ...over,
  });
const idOf = async (userId: number, date: string, period: "MORNING") =>
  (
    await db
      .selectFrom("absences")
      .select("id")
      .where("user_id", "=", userId)
      .where("date", "=", date)
      .where("period", "=", period)
      .executeTakeFirstOrThrow()
  ).id;

beforeEach(async () => {
  db = createDb(":memory:");
  await migrateToLatest(db);
  await seed(db, { monday: "2026-10-19" });
  const users = await listLoginUsers(db);
  const by = (n: string) => users.find((u) => u.name === n)!;
  [alice, bob, admin, visitor] = [
    by("Alice"),
    by("Bob"),
    by("Admin"),
    by("Visiteur"),
  ];
});
afterEach(async () => {
  await db.destroy();
});

describe("declareAbsence : droits", () => {
  it("Alice déclare sa propre absence : 2 demi-journées, 1 ligne d'audit sans motif", async () => {
    const before = await absenceCount(alice.id);
    expect(await declare(alice)).toEqual({ ok: true, count: 2 });
    expect(await absenceCount(alice.id)).toBe(before + 2);
    const rows = await auditRows();
    expect(rows).toHaveLength(1);
    expect(rows[0]).toMatchObject({
      actor_user_id: alice.id,
      action: "absence.create",
      entity: "user",
      entity_id: String(alice.id),
    });
    expect(JSON.stringify(rows)).not.toMatch(/SICK|Rendez-vous/);
  });

  it("Alice poste l'identifiant de Bob comme propriétaire → refus, aucune ligne, refus journalisé", async () => {
    const before = await absenceCount();
    await expect(declare(alice, { userId: bob.id })).rejects.toBeInstanceOf(
      ForbiddenError,
    );
    expect(await absenceCount()).toBe(before);
    const rows = await auditRows();
    expect(rows).toHaveLength(1);
    expect(rows[0]).toMatchObject({
      actor_user_id: alice.id,
      action: "authz.denied",
      entity: "absence:write",
      entity_id: String(bob.id),
    });
  });

  it("un propriétaire illisible est refusé pour un utilisateur, jamais accepté par défaut", async () => {
    await expect(declare(alice, { userId: "abc" })).rejects.toBeInstanceOf(
      ForbiddenError,
    );
    await expect(declare(alice, { userId: undefined })).rejects.toBeInstanceOf(
      ForbiddenError,
    );
  });

  it("le visiteur, l'anonyme et un compte désactivé sont refusés et journalisés", async () => {
    await expect(
      declare(visitor, { userId: visitor.id }),
    ).rejects.toBeInstanceOf(ForbiddenError);
    await expect(declare(null)).rejects.toBeInstanceOf(ForbiddenError);
    await expect(declare({ ...alice, active: false })).rejects.toBeInstanceOf(
      ForbiddenError,
    );
    expect((await auditRows()).map((r) => r.actor_user_id)).toEqual([
      visitor.id,
      null,
      alice.id,
    ]);
  });

  it("l'administrateur déclare pour Bob", async () => {
    expect(await declare(admin, { userId: bob.id })).toEqual({
      ok: true,
      count: 2,
    });
    expect((await auditRows())[0]).toMatchObject({
      actor_user_id: admin.id,
      entity_id: String(bob.id),
    });
  });
});

describe("declareAbsence : validation et règles", () => {
  it.each([
    ["fin avant début", { from: "2026-10-26", to: "2026-10-23" }],
    ["date inexistante", { from: "2026-02-30", to: "2026-02-30" }],
    ["date non ISO", { from: "23/10/2026", to: "23/10/2026" }],
    ["plus de 365 jours", { from: "2026-10-01", to: "2027-12-31" }],
    ["type inconnu", { type: "HACK" }],
    ["moment inconnu", { moment: "NIGHT" }],
    ["commentaire de 101 caractères", { comment: "x".repeat(101) }],
    ["week-end seulement", { from: "2026-10-24", to: "2026-10-25" }],
  ])("refuse : %s", async (_, over) => {
    const before = await absenceCount();
    expect(await declare(alice, over)).toEqual({ ok: false, error: "invalid" });
    expect(await absenceCount()).toBe(before);
  });

  it("ignore les week-ends d'une période : ven. 23 → lun. 26 = 4 demi-journées", async () => {
    expect(await declare(alice, { to: "2026-10-26" })).toEqual({
      ok: true,
      count: 4,
    });
    const dates = (
      await db
        .selectFrom("absences")
        .select("date")
        .where("user_id", "=", alice.id)
        .execute()
    ).map((r) => r.date);
    expect(dates).not.toContain("2026-10-24");
    expect(dates).not.toContain("2026-10-25");
  });

  it("une demi-journée déjà déclarée → conflit, rien n'est écrit (tout ou rien)", async () => {
    const before = await absenceCount();
    // lundi 19 matin : RTT d'Alice déjà en base ; mardi 20 est libre
    expect(
      await declare(alice, { from: "2026-10-19", to: "2026-10-20" }),
    ).toEqual({ ok: false, error: "conflict" });
    expect(await absenceCount()).toBe(before);
  });

  it("l'autre demi-journée du même jour reste libre : lundi 19 après-midi", async () => {
    expect(
      await declare(alice, {
        from: "2026-10-19",
        to: "2026-10-19",
        moment: "AFTERNOON",
      }),
    ).toEqual({ ok: true, count: 1 });
  });

  it("personne inconnue (administrateur) → unknown_user", async () => {
    expect(await declare(admin, { userId: 99999 })).toEqual({
      ok: false,
      error: "unknown_user",
    });
  });

  it("les 6 types sont acceptés par le service et par la contrainte CHECK de la base", async () => {
    // Six jours ouvrés : lun. 2 → ven. 6 nov., puis lun. 9 nov. (rien ne tombe un week-end).
    const days = [
      "2026-11-02",
      "2026-11-03",
      "2026-11-04",
      "2026-11-05",
      "2026-11-06",
      "2026-11-09",
    ];
    expect(ABSENCE_TYPES).toHaveLength(days.length);
    for (const [i, type] of ABSENCE_TYPES.entries()) {
      const out = await declare(alice, { from: days[i], to: days[i], type });
      expect(out).toEqual({ ok: true, count: 2 });
    }
    const stored = await db
      .selectFrom("absences")
      .select("type")
      .where("date", ">=", "2026-11-02")
      .execute();
    expect(new Set(stored.map((r) => r.type))).toEqual(new Set(ABSENCE_TYPES));
  });
});

describe("removeAbsence", () => {
  it("Alice supprime sa propre absence", async () => {
    const target = await idOf(alice.id, "2026-10-19", "MORNING");
    expect(await removeAbsence(db, alice, { id: String(target) })).toEqual({
      ok: true,
      count: 1,
    });
    expect(
      await db
        .selectFrom("absences")
        .select("id")
        .where("id", "=", target)
        .execute(),
    ).toHaveLength(0);
    expect((await auditRows())[0]).toMatchObject({
      action: "absence.delete",
      entity: "absence",
      entity_id: String(target),
    });
  });

  it("Alice supprime l'absence de Bob par son id → refus, la ligne reste, refus journalisé", async () => {
    const target = await idOf(bob.id, "2026-10-19", "MORNING");
    const before = await absenceCount();
    await expect(
      removeAbsence(db, alice, { id: String(target) }),
    ).rejects.toBeInstanceOf(ForbiddenError);
    expect(await absenceCount()).toBe(before);
    expect((await auditRows())[0]).toMatchObject({
      actor_user_id: alice.id,
      action: "authz.denied",
      entity_id: String(bob.id),
    });
  });

  it("le propriétaire n'est pas lu dans le formulaire : un `userId` posté ne change rien", async () => {
    const target = await idOf(bob.id, "2026-10-19", "MORNING");
    await expect(
      removeAbsence(db, alice, {
        id: String(target),
        userId: alice.id,
        ownerId: alice.id,
      }),
    ).rejects.toBeInstanceOf(ForbiddenError);
  });

  it("l'administrateur supprime celle de Bob ; le visiteur est refusé", async () => {
    const target = await idOf(bob.id, "2026-10-19", "MORNING");
    await expect(
      removeAbsence(db, visitor, { id: String(target) }),
    ).rejects.toBeInstanceOf(ForbiddenError);
    expect(await removeAbsence(db, admin, { id: String(target) })).toEqual({
      ok: true,
      count: 1,
    });
  });

  it("id inconnu : not_found pour l'admin, refus pour un utilisateur ; id invalide : invalid", async () => {
    expect(await removeAbsence(db, admin, { id: "99999" })).toEqual({
      ok: false,
      error: "not_found",
    });
    await expect(
      removeAbsence(db, alice, { id: "99999" }),
    ).rejects.toBeInstanceOf(ForbiddenError);
    expect(await removeAbsence(db, admin, { id: "abc" })).toEqual({
      ok: false,
      error: "invalid",
    });
  });
});
