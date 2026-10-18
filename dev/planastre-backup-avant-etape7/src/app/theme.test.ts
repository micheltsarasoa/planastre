import { describe, expect, it } from "vitest";
import { parseTheme } from "./theme.ts";

describe("parseTheme", () => {
  it.each(["system", "light", "dark"] as const)("accepte %s", (t) => {
    expect(parseTheme(t)).toBe(t);
  });

  it.each([undefined, "", "Dark", "auto", "constructor", "<script>"])(
    "valeur inconnue %j → system",
    (v) => {
      expect(parseTheme(v)).toBe("system");
    },
  );
});
