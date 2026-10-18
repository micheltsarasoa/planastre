// Préférence de thème : cookie lu côté serveur, donc pas de script ni de flash au chargement.
export const THEME_COOKIE = "planastre_theme";
export const THEMES = ["system", "light", "dark"] as const;
export type Theme = (typeof THEMES)[number];

export const THEME_LABEL: Record<Theme, string> = {
  system: "Auto",
  light: "Clair",
  dark: "Sombre",
};

// Toute valeur inconnue (cookie modifié à la main) retombe sur le réglage du système.
export function parseTheme(value: string | undefined): Theme {
  return THEMES.find((t) => t === value) ?? "system";
}
