import { describe, expect, it } from "vitest";
import { contentSecurityPolicy, securityHeaders } from "./security-headers";

describe("en-têtes de sécurité", () => {
  it("interdit l'affichage en iframe et les objets", () => {
    expect(contentSecurityPolicy).toContain("frame-ancestors 'none'");
    expect(contentSecurityPolicy).toContain("object-src 'none'");
  });

  it("n'autorise 'unsafe-eval' qu'en développement", () => {
    expect(contentSecurityPolicy).not.toContain("'unsafe-eval'");
  });

  it("pose les en-têtes de base", () => {
    const names = securityHeaders.map((h) => h.key);
    expect(names).toEqual(
      expect.arrayContaining([
        "Content-Security-Policy",
        "X-Content-Type-Options",
        "X-Frame-Options",
        "Referrer-Policy",
      ]),
    );
  });
});
