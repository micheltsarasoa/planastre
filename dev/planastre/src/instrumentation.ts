// Appelé une fois au démarrage du serveur : un mauvais réglage d'authentification
// arrête l'application au lieu de la laisser s'ouvrir sans protection.
export async function register() {
  if (process.env.NEXT_RUNTIME === "nodejs") {
    await import("./instrumentation-node.ts");
  }
}
