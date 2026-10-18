import { describe, expect, it } from "vitest";
import {
  SESSION_TTL_SECONDS,
  signSession,
  verifySession,
} from "./session-token.ts";

const SECRET = "a".repeat(32);
const NOW = 1_800_000_000;

describe("jeton de session", () => {
  it("aller-retour : rend l'identifiant", () => {
    expect(verifySession(signSession(42, SECRET, NOW), SECRET, NOW + 10)).toBe(
      42,
    );
  });

  it("expire exactement à la fin de la durée de vie", () => {
    const t = signSession(42, SECRET, NOW);
    expect(verifySession(t, SECRET, NOW + SESSION_TTL_SECONDS - 1)).toBe(42);
    expect(verifySession(t, SECRET, NOW + SESSION_TTL_SECONDS)).toBeNull();
  });

  it("refuse un autre secret", () => {
    const t = signSession(42, SECRET, NOW);
    expect(verifySession(t, "b".repeat(32), NOW)).toBeNull();
  });

  it("refuse un identifiant ou une expiration modifiés", () => {
    const [id, exp, sig] = signSession(42, SECRET, NOW).split(".");
    expect(verifySession(`1.${exp}.${sig}`, SECRET, NOW)).toBeNull();
    expect(
      verifySession(`${id}.${Number(exp) + 999}.${sig}`, SECRET, NOW),
    ).toBeNull();
  });

  it("refuse les jetons mal formés sans lever d'erreur", () => {
    for (const t of ["", "abc", "1.2", "1.2.zz", "-1.2." + "0".repeat(64)]) {
      expect(verifySession(t, SECRET, NOW)).toBeNull();
    }
  });
});
