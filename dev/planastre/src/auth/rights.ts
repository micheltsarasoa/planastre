// Matrice des droits : la SEULE source de vérité (CLAUDE.md, règle 4). Pure, sans Next ni base.
// Refus par défaut : sans acteur, acteur désactivé, ou action inconnue → false.
import type { Role } from "../db/schema.ts";

export interface Actor {
  id: number;
  role: Role;
  active: boolean;
}

export type Action =
  | "planning:read"
  | "absence:write" // créer, modifier, supprimer une absence
  | "absence:readReason" // voir le type et le motif (sinon « Absent »)
  | "admin:manage"; // utilisateurs, TMA, affectations, fermetures, fériés

// ownerId = propriétaire de l'absence visée (undefined hors absence).
const RULES: Record<Action, (a: Actor, ownerId?: number) => boolean> = {
  "planning:read": () => true,
  "absence:write": (a, o) =>
    a.role === "ADMIN" || (a.role === "USER" && o === a.id),
  "absence:readReason": (a, o) =>
    a.role === "ADMIN" || (a.role === "USER" && o === a.id),
  "admin:manage": (a) => a.role === "ADMIN",
};

export function can(
  actor: Actor | null,
  action: Action,
  ownerId?: number,
): boolean {
  if (!actor || !actor.active) return false;
  if (!Object.hasOwn(RULES, action)) return false; // « constructor », « __proto__ »…
  return RULES[action](actor, ownerId);
}

export const ROLE_LABEL: Record<Role, string> = {
  VISITOR: "Visiteur",
  USER: "Utilisateur",
  ADMIN: "Administrateur",
};
