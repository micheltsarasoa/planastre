import type { Kysely } from "kysely";
import type { DB, Role } from "./schema.ts";

export interface UserRow {
  id: number;
  name: string;
  role: Role;
  active: boolean;
}

const toUser = (u: {
  id: number;
  name: string;
  role: Role;
  active: number;
}): UserRow => ({ ...u, active: u.active === 1 });

export async function findUser(
  db: Kysely<DB>,
  id: number,
): Promise<UserRow | null> {
  const u = await db
    .selectFrom("users")
    .select(["id", "name", "role", "active"])
    .where("id", "=", id)
    .executeTakeFirst();
  return u ? toUser(u) : null;
}

/** Utilisateurs proposés par le faux login (actifs seulement). */
export async function listLoginUsers(db: Kysely<DB>): Promise<UserRow[]> {
  const rows = await db
    .selectFrom("users")
    .select(["id", "name", "role", "active"])
    .where("active", "=", 1)
    .orderBy("name")
    .execute();
  return rows.map(toUser);
}

/** Collaborateurs actifs (rôle utilisateur) : ceux qui peuvent être affectés à une TMA. */
export async function listStaff(
  db: Kysely<DB>,
): Promise<{ userId: number; name: string }[]> {
  const rows = await db
    .selectFrom("users")
    .select(["id", "name"])
    .where("active", "=", 1)
    .where("role", "=", "USER")
    .orderBy("name")
    .execute();
  return rows.map((r) => ({ userId: r.id, name: r.name }));
}
