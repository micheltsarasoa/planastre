import { Button } from "@/components/ui/button";
import { setTheme } from "./theme-actions.ts";
import { THEMES, THEME_LABEL, type Theme } from "./theme.ts";

export function ThemeSwitch({ current }: { current: Theme }) {
  return (
    <form action={setTheme}>
      <div role="group" aria-label="Thème" className="flex gap-1">
        {THEMES.map((t) => (
          <Button
            key={t}
            type="submit"
            name="theme"
            value={t}
            variant="ghost"
            aria-pressed={current === t}
          >
            {THEME_LABEL[t]}
          </Button>
        ))}
      </div>
    </form>
  );
}
