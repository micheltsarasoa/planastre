import { sql, type Kysely } from "kysely";

// Schema builder uniquement (portable SQLite ↔ SQL Server). Pas de « down » en MVP : ADR 0001.
// ponytail: external_id est UNIQUE et nullable. SQL Server n'admet qu'un seul NULL dans une
// contrainte UNIQUE : à remplacer par un index unique filtré lors de la bascule.
export async function up(db: Kysely<unknown>): Promise<void> {
  await db.schema
    .createTable("users")
    .addColumn("id", "integer", (c) => c.primaryKey().autoIncrement())
    .addColumn("external_id", "varchar(100)", (c) => c.unique())
    .addColumn("email", "varchar(200)", (c) => c.notNull().unique())
    .addColumn("name", "varchar(100)", (c) => c.notNull())
    .addColumn("role", "varchar(10)", (c) =>
      c.notNull().check(sql`role in ('VISITOR','USER','ADMIN')`),
    )
    .addColumn("active", "integer", (c) =>
      c
        .notNull()
        .defaultTo(1)
        .check(sql`active in (0,1)`),
    )
    .execute();

  await db.schema
    .createTable("tma")
    .addColumn("id", "integer", (c) => c.primaryKey().autoIncrement())
    .addColumn("name", "varchar(100)", (c) => c.notNull().unique())
    .execute();

  await db.schema
    .createTable("assignments")
    .addColumn("id", "integer", (c) => c.primaryKey().autoIncrement())
    .addColumn("user_id", "integer", (c) => c.notNull().references("users.id"))
    .addColumn("tma_id", "integer", (c) => c.notNull().references("tma.id"))
    .addColumn("level", "integer", (c) => c.notNull().check(sql`level >= 1`))
    .addColumn("start_date", "varchar(10)", (c) => c.notNull())
    .addColumn("end_date", "varchar(10)")
    .addUniqueConstraint("assignments_user_tma_start", [
      "user_id",
      "tma_id",
      "start_date",
    ])
    .addCheckConstraint(
      "assignments_period",
      sql`end_date is null or end_date >= start_date`,
    )
    .execute();

  await db.schema
    .createTable("absences")
    .addColumn("id", "integer", (c) => c.primaryKey().autoIncrement())
    .addColumn("user_id", "integer", (c) => c.notNull().references("users.id"))
    .addColumn("date", "varchar(10)", (c) => c.notNull())
    .addColumn("period", "varchar(10)", (c) =>
      c.notNull().check(sql`period in ('MORNING','AFTERNOON')`),
    )
    .addColumn("type", "varchar(20)", (c) =>
      c
        .notNull()
        .check(
          sql`type in ('LEAVE','RTT','SICK','PART_TIME','MISSION_INTERNAL','MISSION_EXTERNAL')`,
        ),
    )
    .addColumn("comment", "varchar(100)")
    .addUniqueConstraint("absences_user_date_period", [
      "user_id",
      "date",
      "period",
    ])
    .execute();
  await db.schema
    .createIndex("absences_date")
    .on("absences")
    .column("date")
    .execute();

  await db.schema
    .createTable("closures")
    .addColumn("id", "integer", (c) => c.primaryKey().autoIncrement())
    .addColumn("tma_id", "integer", (c) => c.notNull().references("tma.id"))
    .addColumn("date", "varchar(10)", (c) => c.notNull())
    .addUniqueConstraint("closures_tma_date", ["tma_id", "date"])
    .execute();

  await db.schema
    .createTable("holidays")
    .addColumn("date", "varchar(10)", (c) => c.primaryKey())
    .addColumn("label", "varchar(100)", (c) => c.notNull())
    .execute();

  await db.schema
    .createTable("audit_log")
    .addColumn("id", "integer", (c) => c.primaryKey().autoIncrement())
    .addColumn("at", "varchar(30)", (c) => c.notNull())
    .addColumn("actor_user_id", "integer", (c) => c.references("users.id"))
    .addColumn("action", "varchar(50)", (c) => c.notNull())
    .addColumn("entity", "varchar(50)", (c) => c.notNull())
    .addColumn("entity_id", "varchar(50)")
    .execute();
}
