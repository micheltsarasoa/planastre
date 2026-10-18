import { CircleAlert } from "lucide-react";
import Link from "next/link";

/**
 * Bandeau administrateur : fériés de l'année suivante absents (Q8). Ambre (« à surveiller »),
 * pas rouge : le rouge reste réservé à « aucune personne ». Icône + texte, jamais la couleur seule.
 */
export function HolidayBanner({ year }: { year: number }) {
  return (
    <section
      aria-label="Jours fériés manquants"
      className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-watch-solid bg-watch-bg px-4 py-2 text-watch-fg"
    >
      <CircleAlert aria-hidden="true" size={18} className="shrink-0" />
      <p className="min-w-60 flex-1">
        <strong>Les jours fériés de {year} ne sont pas saisis.</strong> Ils
        s&apos;afficheront comme des jours ouvrés, avec de fausses alertes de
        couverture.
      </p>
      <Link
        href="/admin/feries"
        className="inline-flex min-h-6 items-center font-medium underline pointer-coarse:min-h-11"
      >
        Saisir les fériés
      </Link>
    </section>
  );
}
