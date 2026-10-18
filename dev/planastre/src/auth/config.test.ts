import { describe, expect, it } from "vitest";
import { authConfig, isLocalHost } from "./config.ts";

const SECRET = "s".repeat(32);

describe("authConfig", () => {
  it("accepte AUTH_MODE=dev avec un secret assez long", () => {
    expect(authConfig({ AUTH_MODE: "dev", SESSION_SECRET: SECRET })).toEqual({
      mode: "dev",
      secret: SECRET,
    });
  });

  it("refuse de démarrer en production sans AUTH_MODE explicite", () => {
    expect(() =>
      authConfig({ NODE_ENV: "production", SESSION_SECRET: SECRET }),
    ).toThrow("AUTH_MODE");
  });

  it("refuse un mode inconnu ou vide", () => {
    for (const AUTH_MODE of ["", "none", "DEV", "entra"]) {
      expect(() => authConfig({ AUTH_MODE, SESSION_SECRET: SECRET })).toThrow(
        "AUTH_MODE",
      );
    }
  });

  it("refuse un secret absent ou trop court", () => {
    expect(() => authConfig({ AUTH_MODE: "dev" })).toThrow("SESSION_SECRET");
    expect(() =>
      authConfig({ AUTH_MODE: "dev", SESSION_SECRET: "court" }),
    ).toThrow("SESSION_SECRET");
  });
});

describe("isLocalHost", () => {
  it("accepte seulement la boucle locale", () => {
    for (const h of [
      "127.0.0.1:3000",
      "localhost",
      "LOCALHOST:3000",
      "[::1]",
    ]) {
      expect(isLocalHost(h)).toBe(true);
    }
  });

  it("refuse tout autre nom d'hôte, dont les ruses courantes", () => {
    for (const h of [
      null,
      "",
      "planastre.spc.fr",
      "evil.com:3000",
      "127.0.0.1.evil.com",
      "localhost.evil.com",
      "0.0.0.0:3000",
    ]) {
      expect(isLocalHost(h)).toBe(false);
    }
  });
});
