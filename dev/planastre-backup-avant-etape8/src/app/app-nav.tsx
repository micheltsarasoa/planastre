"use client";

import { CalendarDays, Clock, TriangleAlert, Users } from "lucide-react";
import Link from "next/link";
import { usePathname } from "next/navigation";

// Barre latérale au bureau, barre du bas sur téléphone (maquette A et maquette Mobile).
const ITEMS = [
  { href: "/planning", label: "Planning", Icon: CalendarDays },
  { href: "/astreintes", label: "Astreintes", Icon: Users },
  { href: "/alertes", label: "Alertes", Icon: TriangleAlert },
  { href: "/absences", label: "Mes absences", Icon: Clock },
] as const;

export function AppNav({ gapCount }: { gapCount: number }) {
  const pathname = usePathname();
  return (
    <nav
      aria-label="Navigation principale"
      className="fixed inset-x-0 bottom-0 z-20 flex h-17 border-t border-line bg-raised md:static md:h-auto md:flex-col md:gap-1 md:border-0 md:bg-transparent"
    >
      {ITEMS.map(({ href, label, Icon }) => {
        const current = pathname === href || pathname.startsWith(`${href}/`);
        return (
          <Link
            key={href}
            href={href}
            aria-current={current ? "page" : undefined}
            className={`relative flex min-h-11 flex-1 flex-col items-center justify-center gap-0.5 text-xs md:h-8 md:min-h-0 md:flex-none md:flex-row md:justify-start md:gap-2.5 md:rounded-control md:px-2 md:text-sm ${
              current
                ? "font-semibold text-accent md:bg-accent-soft md:font-medium"
                : "text-muted hover:text-fg"
            }`}
          >
            <Icon aria-hidden="true" size={18} />
            <span className="md:flex-1">{label}</span>
            {href === "/alertes" && gapCount > 0 && (
              <span className="absolute top-1 left-1/2 ml-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-gap-strong-bg px-1.5 text-xs font-semibold text-gap-strong-fg md:static md:ml-0">
                {gapCount}
                <span className="sr-only">
                  {" "}
                  {gapCount === 1
                    ? "demi-journée sans personne"
                    : "demi-journées sans personne"}{" "}
                  dans les 14 prochains jours
                </span>
              </span>
            )}
          </Link>
        );
      })}
    </nav>
  );
}
