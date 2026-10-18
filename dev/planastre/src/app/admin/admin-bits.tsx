import { Check, CircleX } from "lucide-react";
import type { ReactNode } from "react";
import { PageHeader, Segmented } from "../ui-bits.tsx";

// Éléments communs aux pages d'administration. Pas de maquette validée pour ces écrans :
// ils reprennent les composants des pages validées (en-tête, onglets, cartes, tableaux).

const TABS = [
  { href: "/admin/tma", text: "TMA et affectations" },
  { href: "/admin/utilisateurs", text: "Utilisateurs" },
  { href: "/admin/feries", text: "Jours fériés" },
] as const;

export function AdminHeader({
  active,
}: {
  active: (typeof TABS)[number]["href"];
}) {
  return (
    <PageHeader title="Administration">
      <Segmented
        label="Sections de l'administration"
        items={TABS.map((t) => ({ ...t, active: t.href === active }))}
      />
    </PageHeader>
  );
}

// Résultat d'une action, lu dans l'URL. Valeur inconnue : aucun message. Ton sobre.
const MESSAGES: Record<string, { text: string; error: boolean }> = {
  saved: { text: "Enregistré.", error: false },
  deleted: { text: "Supprimé.", error: false },
  invalid: {
    text: "Valeurs invalides : vérifiez les champs (dates, niveau, e-mail, longueur).",
    error: true,
  },
  not_found: { text: "Élément introuvable (déjà supprimé ?).", error: true },
  duplicate: {
    text: "Cet élément existe déjà (ou il n'y a rien de nouveau à enregistrer).",
    error: true,
  },
  overlap: {
    text: "Cette personne est déjà affectée à cette TMA sur une partie de cette période.",
    error: true,
  },
  not_assignable: {
    text: "Seule une personne active de rôle Utilisateur peut être affectée.",
    error: true,
  },
  self: {
    text: "Vous ne pouvez ni retirer votre propre rôle d'administrateur ni vous désactiver.",
    error: true,
  },
  forbidden: { text: "Action refusée.", error: true },
};

export function AdminStatus({ status }: { status: unknown }) {
  const message =
    typeof status === "string" && Object.hasOwn(MESSAGES, status)
      ? MESSAGES[status]
      : undefined;
  if (!message) return null;
  return (
    <p
      role={message.error ? "alert" : "status"}
      className="flex items-center gap-2 rounded-control border border-line-strong bg-surface px-3 py-2"
    >
      {message.error ? (
        <CircleX aria-hidden="true" size={16} />
      ) : (
        <Check aria-hidden="true" size={16} />
      )}
      {message.text}
    </p>
  );
}

/** Carte d'un bloc de l'administration. */
export function Card({
  title,
  id,
  children,
}: {
  title: ReactNode;
  id: string;
  children: ReactNode;
}) {
  return (
    <section
      aria-labelledby={id}
      className="flex flex-col gap-3 rounded-xl border border-line bg-raised p-4 shadow-soft"
    >
      <h2 id={id} className="text-[15px] font-semibold">
        {title}
      </h2>
      {children}
    </section>
  );
}

/** Étiquette au-dessus d'un champ. */
export function Field({
  label,
  children,
  className = "",
}: {
  label: string;
  children: ReactNode;
  className?: string;
}) {
  return (
    <label className={`flex flex-col gap-1 text-[13px] ${className}`}>
      {label}
      {children}
    </label>
  );
}

/** Tableau défilant sur petit écran, en-têtes en colonnes. */
export function DataTable({
  caption,
  heads,
  children,
}: {
  caption: string;
  heads: string[];
  children: ReactNode;
}) {
  return (
    <div className="relative overflow-x-auto rounded-control border border-line">
      <table className="w-full border-collapse">
        <caption className="sr-only">{caption}</caption>
        <thead className="bg-surface text-left text-xs text-muted">
          <tr>
            {heads.map((h) => (
              <th key={h} scope="col" className="px-3 py-2 font-medium">
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>{children}</tbody>
      </table>
    </div>
  );
}
