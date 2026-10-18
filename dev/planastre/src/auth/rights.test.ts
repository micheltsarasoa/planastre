import { describe, expect, it } from "vitest";
import { can, type Action, type Actor } from "./rights.ts";

const visitor: Actor = { id: 1, role: "VISITOR", active: true };
const alice: Actor = { id: 2, role: "USER", active: true };
const bob: Actor = { id: 3, role: "USER", active: true };
const admin: Actor = { id: 4, role: "ADMIN", active: true };

// Une ligne par cas : [libellé, acteur, action, propriétaire de l'absence, attendu]
const MATRIX: [string, Actor | null, Action, number | undefined, boolean][] = [
  // lecture du planning : tout acteur actif
  ["visiteur lit le planning", visitor, "planning:read", undefined, true],
  ["utilisateur lit le planning", alice, "planning:read", undefined, true],
  ["admin lit le planning", admin, "planning:read", undefined, true],
  ["anonyme ne lit pas le planning", null, "planning:read", undefined, false],

  // écriture d'absence
  ["visiteur n'écrit pas", visitor, "absence:write", visitor.id, false],
  ["visiteur n'écrit pas celle d'un autre", visitor, "absence:write", 2, false],
  ["utilisateur écrit SA absence", alice, "absence:write", alice.id, true],
  [
    "utilisateur n'écrit PAS l'absence d'un collègue",
    alice,
    "absence:write",
    bob.id,
    false,
  ],
  [
    "utilisateur sans propriétaire désigné : refus",
    alice,
    "absence:write",
    undefined,
    false,
  ],
  ["admin écrit celle d'un autre", admin, "absence:write", alice.id, true],
  ["anonyme n'écrit pas", null, "absence:write", alice.id, false],

  // motif et type d'absence
  ["utilisateur voit son motif", alice, "absence:readReason", alice.id, true],
  [
    "utilisateur ne voit PAS le motif d'un collègue",
    alice,
    "absence:readReason",
    bob.id,
    false,
  ],
  ["admin voit tous les motifs", admin, "absence:readReason", alice.id, true],
  [
    "visiteur ne voit aucun motif",
    visitor,
    "absence:readReason",
    alice.id,
    false,
  ],
  ["anonyme ne voit aucun motif", null, "absence:readReason", alice.id, false],

  // administration
  ["admin administre", admin, "admin:manage", undefined, true],
  ["utilisateur n'administre pas", alice, "admin:manage", undefined, false],
  ["visiteur n'administre pas", visitor, "admin:manage", undefined, false],
  ["anonyme n'administre pas", null, "admin:manage", undefined, false],
];

describe("matrice des droits", () => {
  it.each(MATRIX)("%s", (_label, actor, action, ownerId, expected) => {
    expect(can(actor, action, ownerId)).toBe(expected);
  });

  it("refuse tout à un compte désactivé, même administrateur", () => {
    const off: Actor = { ...admin, active: false };
    for (const a of [
      "planning:read",
      "absence:write",
      "absence:readReason",
      "admin:manage",
    ] as const) {
      expect(can(off, a, off.id)).toBe(false);
    }
  });

  it("refuse par défaut une action inconnue ou piégée", () => {
    for (const a of ["", "delete:everything", "constructor", "__proto__"]) {
      expect(can(admin, a as Action)).toBe(false);
    }
  });
});
