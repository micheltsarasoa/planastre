// Jeton de session signé : `userId.expiration.HMAC-SHA256`. Pur (horloge et secret passés en argument).
// Ne porte que l'identifiant : le rôle et l'état actif sont relus en base à chaque requête.
import { createHmac, timingSafeEqual } from "node:crypto";

export const SESSION_TTL_SECONDS = 8 * 60 * 60;

const mac = (body: string, secret: string) =>
  createHmac("sha256", secret).update(body).digest("hex");

export function signSession(
  userId: number,
  secret: string,
  nowSeconds: number,
): string {
  const body = `${userId}.${nowSeconds + SESSION_TTL_SECONDS}`;
  return `${body}.${mac(body, secret)}`;
}

/** Identifiant de l'utilisateur si le jeton est authentique et non expiré, sinon null. */
export function verifySession(
  token: string,
  secret: string,
  nowSeconds: number,
): number | null {
  const m = /^(\d{1,15})\.(\d{1,15})\.([0-9a-f]{64})$/.exec(token);
  if (!m) return null;
  const [, id, exp, sig] = m as unknown as [string, string, string, string];
  const expected = mac(`${id}.${exp}`, secret);
  if (!timingSafeEqual(Buffer.from(sig), Buffer.from(expected))) return null;
  if (Number(exp) <= nowSeconds) return null;
  return Number(id);
}
