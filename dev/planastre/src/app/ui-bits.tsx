import { CircleAlert, CircleCheck, TriangleAlert } from "lucide-react";
import Link from "next/link";
import type { ReactNode } from "react";

// Petits éléments communs aux pages de l'étape 7 (maquettes A, C et Mobile).

/** Bandeau d'en-tête de page : titre à gauche, contrôles à la suite (maquette A). */
export function PageHeader({
  title,
  children,
}: {
  title: ReactNode;
  children?: ReactNode;
}) {
  return (
    <div className="flex min-h-13 flex-wrap items-center gap-x-3 gap-y-2 border-b border-line bg-raised px-5 py-2">
      <h1 className="text-base font-semibold">{title}</h1>
      {children}
    </div>
  );
}

/** Choix exclusif par liens (Équipe/Domaine, Matin/Après-midi) : l'état vit dans l'URL. */
export function Segmented({
  label,
  items,
}: {
  label: string;
  items: { href: string; text: string; active: boolean }[];
}) {
  return (
    <nav
      aria-label={label}
      className="inline-flex gap-0.5 rounded-lg border border-line bg-page p-0.5"
    >
      {items.map((i) => (
        <Link
          key={i.text}
          href={i.href}
          aria-current={i.active ? "true" : undefined}
          className={`inline-flex min-h-6 items-center rounded-md px-2.5 text-[13px] pointer-coarse:min-h-11 ${
            i.active
              ? "bg-raised font-medium text-fg shadow-soft"
              : "text-muted hover:text-fg"
          }`}
        >
          {i.text}
        </Link>
      ))}
    </nav>
  );
}

export type Status = "gap" | "watch" | "ok";

const TONE: Record<Status, string> = {
  gap: "bg-gap-strong-bg text-gap-strong-fg",
  watch: "bg-watch-bg text-watch-fg [&_svg]:text-watch-solid",
  ok: "bg-ok-bg text-ok-fg [&_svg]:text-ok-solid",
};
const ICON = { gap: TriangleAlert, watch: CircleAlert, ok: CircleCheck };

/** Pastille de statut : couleur + icône + texte, jamais la couleur seule (CLAUDE.md, règle 9). */
export function StatusBadge({
  status,
  children,
}: {
  status: Status;
  children: ReactNode;
}) {
  const Icon = ICON[status];
  return (
    <span
      className={`inline-flex min-h-6 items-center gap-1 rounded-full px-2 text-xs font-semibold ${TONE[status]}`}
    >
      <Icon aria-hidden="true" size={12} />
      {children}
    </span>
  );
}

export const statusOf = (count: number): Status =>
  count === 0 ? "gap" : count === 1 ? "watch" : "ok";

export const plural = (n: number, one: string, many: string) =>
  n === 1 ? one : many;
