import type { Generated } from "kysely";

export type Role = "VISITOR" | "USER" | "ADMIN";
export type Period = "MORNING" | "AFTERNOON";
export type AbsenceType =
  | "LEAVE"
  | "RTT"
  | "SICK"
  | "PART_TIME"
  | "MISSION_INTERNAL"
  | "MISSION_EXTERNAL";

export interface UsersTable {
  id: Generated<number>;
  external_id: string | null; // identifiant Entra, rempli avec le SSO
  email: string; // en minuscules (imposé par zod)
  name: string;
  role: Role;
  active: Generated<number>; // 1 = actif, 0 = désactivé (exclu du calcul)
}

export interface TmaTable {
  id: Generated<number>;
  name: string;
}

export interface AssignmentsTable {
  id: Generated<number>;
  user_id: number;
  tma_id: number;
  level: number; // 1 = appelé en premier
  start_date: string; // incluse
  end_date: string | null; // incluse ; null = sans fin
}

export interface AbsencesTable {
  id: Generated<number>;
  user_id: number;
  date: string; // YYYY-MM-DD
  period: Period;
  type: AbsenceType; // sensible : masqué hors intéressé et admin
  comment: string | null;
}

export interface ClosuresTable {
  id: Generated<number>;
  tma_id: number;
  date: string;
}

export interface HolidaysTable {
  date: string;
  label: string;
}

export interface AuditLogTable {
  id: Generated<number>;
  at: string; // horodatage UTC ISO
  actor_user_id: number | null;
  action: string;
  entity: string;
  entity_id: string | null; // jamais de type ni de motif d'absence ici
}

export interface DB {
  users: UsersTable;
  tma: TmaTable;
  assignments: AssignmentsTable;
  absences: AbsencesTable;
  closures: ClosuresTable;
  holidays: HolidaysTable;
  audit_log: AuditLogTable;
}
