import type { Metadata } from "next";
import { Inter } from "next/font/google";
import { cookies } from "next/headers";
import Link from "next/link";
import { missingHolidayYear } from "../admin/holiday-notice.ts";
import { logout } from "../auth/actions.ts";
import { can, ROLE_LABEL } from "../auth/rights.ts";
import { currentUser } from "../auth/session.ts";
import { listHolidays } from "../db/admin.ts";
import { getDb } from "../db/instance.ts";
import { loadHorizon } from "../db/horizon.ts";
import { buildAlerts, summarizeGaps } from "../horizon/view.ts";
import { addDays, todayParis } from "../lib/dates.ts";
import { Button } from "@/components/ui/button";
import { HolidayBanner } from "./admin/holiday-banner.tsx";
import { AppNav } from "./app-nav.tsx";
import "./globals.css";
import { THEME_COOKIE, parseTheme } from "./theme.ts";
import { ThemeSwitch } from "./theme-switch.tsx";

const inter = Inter({
  variable: "--font-inter",
  subsets: ["latin"],
});

export const metadata: Metadata = {
  title: "Planastre",
  description: "Planning des absences et de la couverture des TMA",
};

export default async function RootLayout({ children }: LayoutProps<"/">) {
  const user = await currentUser();
  const theme = parseTheme((await cookies()).get(THEME_COOKIE)?.value);
  // Pastille « Alertes » : demi-journées sans personne dans les 14 prochains jours (toutes les TMA).
  // Le layout ne se rejoue pas à chaque navigation : les actions d'absence le revalident.
  let gapCount = 0;
  // Administrateur : bandeau si les fériés de l'année suivante ne sont pas saisis (Q8).
  const isAdmin = user !== null && can(user, "admin:manage");
  let missingYear: number | null = null;
  if (user) {
    const today = todayParis();
    const { days, snapshot } = await loadHorizon(getDb(), today);
    gapCount = summarizeGaps(
      buildAlerts(snapshot, days),
      addDays(today, 13),
    ).count;
    if (isAdmin) {
      const nextYear = Number(today.slice(0, 4)) + 1;
      const holidays = await listHolidays(getDb(), `${nextYear}-01-01`);
      missingYear = missingHolidayYear(
        holidays.map((h) => h.date),
        today,
      );
    }
  }
  return (
    <html
      lang="fr"
      // « system » : aucun attribut, le CSS suit le réglage du système.
      data-theme={theme === "system" ? undefined : theme}
      className={`${inter.variable} h-full antialiased`}
    >
      <body className="flex min-h-full flex-col bg-page text-fg">
        <a
          href="#main"
          className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-10 focus:rounded-control focus:bg-raised focus:px-3 focus:py-1 focus:shadow-pop"
        >
          Aller au contenu
        </a>
        <div
          role="region"
          aria-label="Mode développement"
          className="flex flex-wrap items-center gap-x-4 gap-y-1 bg-dev-bg px-4 py-1.5 text-xs text-dev-fg"
        >
          <strong>Mode développement</strong>
          <span>Connexion simulée, données fictives.</span>
        </div>
        {/* Barre latérale au bureau, bandeau + barre du bas sur téléphone (maquettes A et Mobile). */}
        <div className="flex flex-1 flex-col md:flex-row">
          <header className="flex flex-wrap items-center gap-x-3 gap-y-2 border-b border-line bg-raised px-4 py-2 md:w-58 md:shrink-0 md:flex-col md:flex-nowrap md:items-stretch md:gap-1 md:border-r md:border-b-0 md:px-3 md:py-3.5">
            <Link
              href="/"
              className="flex items-center gap-2.5 text-base font-semibold tracking-tight md:px-2 md:pb-4"
            >
              <svg
                width="24"
                height="24"
                viewBox="0 0 24 24"
                aria-hidden="true"
              >
                <rect
                  x="2"
                  y="2"
                  width="9"
                  height="9"
                  rx="2"
                  fill="var(--accent)"
                />
                <rect
                  x="13"
                  y="2"
                  width="9"
                  height="9"
                  rx="2"
                  fill="var(--accent)"
                  opacity=".45"
                />
                <rect
                  x="2"
                  y="13"
                  width="9"
                  height="9"
                  rx="2"
                  fill="var(--accent)"
                  opacity=".45"
                />
                <rect
                  x="13"
                  y="13"
                  width="9"
                  height="9"
                  rx="2"
                  fill="var(--gap-solid)"
                />
              </svg>
              Planastre
            </Link>
            {user && <AppNav gapCount={gapCount} isAdmin={isAdmin} />}
            <div className="ml-auto flex flex-wrap items-center gap-x-3 gap-y-2 md:ml-0 md:mt-auto md:flex-col md:items-stretch md:border-t md:border-line md:px-2 md:pt-3">
              <ThemeSwitch current={theme} />
              {user && (
                <form
                  action={logout}
                  className="flex items-center gap-3 md:flex-col md:items-stretch"
                >
                  <span className="flex items-center gap-2.5 text-muted max-md:sr-only">
                    <span
                      aria-hidden="true"
                      className="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-semibold text-accent"
                    >
                      {user.name.slice(0, 2).toUpperCase()}
                    </span>
                    <span>
                      {user.name} · {ROLE_LABEL[user.role]}
                    </span>
                  </span>
                  <Button type="submit" variant="secondary">
                    Se déconnecter
                  </Button>
                </form>
              )}
            </div>
          </header>
          <main
            id="main"
            className="flex min-w-0 flex-1 flex-col pb-17 md:pb-0"
          >
            {missingYear !== null && <HolidayBanner year={missingYear} />}
            {children}
          </main>
        </div>
      </body>
    </html>
  );
}
