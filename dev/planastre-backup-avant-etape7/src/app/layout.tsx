import type { Metadata } from "next";
import { Inter } from "next/font/google";
import { cookies } from "next/headers";
import Link from "next/link";
import { logout } from "../auth/actions.ts";
import { ROLE_LABEL } from "../auth/rights.ts";
import { currentUser } from "../auth/session.ts";
import { Button, buttonVariants } from "@/components/ui/button";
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
        <header className="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line bg-page px-4 py-2">
          <Link href="/" className="text-base font-semibold tracking-tight">
            Planastre
          </Link>
          {user && (
            <nav aria-label="Navigation principale" className="flex gap-1">
              <Link
                href="/planning"
                className={buttonVariants({ variant: "ghost" })}
              >
                Planning
              </Link>
              <Link
                href="/absences"
                className={buttonVariants({ variant: "ghost" })}
              >
                Absences
              </Link>
            </nav>
          )}
          <div className="ml-auto flex flex-wrap items-center gap-x-4 gap-y-2">
            <ThemeSwitch current={theme} />
            {user && (
              <form action={logout} className="flex items-center gap-3">
                <span className="text-muted">
                  {user.name} · {ROLE_LABEL[user.role]}
                </span>
                <Button type="submit" variant="secondary">
                  Se déconnecter
                </Button>
              </form>
            )}
          </div>
        </header>
        <main id="main" className="flex flex-1 flex-col">
          {children}
        </main>
      </body>
    </html>
  );
}
