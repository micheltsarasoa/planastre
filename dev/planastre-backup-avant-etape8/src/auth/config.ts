// Réglages d'authentification. Le faux login n'existe que si AUTH_MODE=dev, explicitement.
// Aucun secret par défaut : un oubli doit empêcher le démarrage, pas l'affaiblir en silence.

export interface AuthConfig {
  mode: "dev";
  secret: string;
}

export function authConfig(
  env: Record<string, string | undefined> = process.env,
): AuthConfig {
  if (env.AUTH_MODE !== "dev") {
    throw new Error(
      'AUTH_MODE doit valoir "dev" (le SSO Entra n\'est pas encore disponible).',
    );
  }
  const secret = env.SESSION_SECRET ?? "";
  if (secret.length < 32) {
    throw new Error("SESSION_SECRET est obligatoire (32 caractères minimum).");
  }
  return { mode: "dev", secret };
}

// Défense en profondeur contre la reliaison DNS : la machine n'écoute déjà que sur 127.0.0.1
// (scripts `dev` et `start`), et le faux login refuse tout autre nom d'hôte.
export function isLocalHost(hostHeader: string | null): boolean {
  if (!hostHeader) return false;
  const host = hostHeader.replace(/:\d+$/, "").toLowerCase();
  return host === "127.0.0.1" || host === "localhost" || host === "[::1]";
}
