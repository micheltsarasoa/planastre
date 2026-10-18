"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import { DayPicker, getDefaultClassNames } from "react-day-picker";
import { fr } from "react-day-picker/locale";
import { buttonVariants } from "@/components/ui/button";
import { cn } from "@/lib/utils";

// Calendrier shadcn (react-day-picker), en français, semaine du lundi, jetons Planastre.
// Le jour sélectionné est celui affiché : conversion ISO dans lib/dates.ts (isoToLocalNoon).
function Calendar({
  className,
  classNames,
  ...props
}: React.ComponentProps<typeof DayPicker>) {
  const d = getDefaultClassNames();
  const nav = cn(
    buttonVariants({ variant: "ghost" }),
    "size-(--cell-size) p-0 select-none aria-disabled:opacity-50",
  );
  // Les extrémités d'une période portent la classe sur la cellule (td), le style va sur son bouton.
  const edge =
    "[&>button]:bg-accent [&>button]:text-accent-fg [&>button:hover]:bg-accent-hover";
  return (
    <DayPicker
      locale={fr}
      weekStartsOn={1}
      showOutsideDays
      className={cn(
        "p-1 [--cell-size:2rem] pointer-coarse:[--cell-size:2.75rem]",
        className,
      )}
      classNames={{
        root: cn("w-fit", d.root),
        months: cn("relative flex flex-col gap-4 sm:flex-row", d.months),
        month: cn("flex flex-col gap-2", d.month),
        nav: cn(
          "absolute inset-x-0 top-0 flex items-center justify-between",
          d.nav,
        ),
        button_previous: cn(nav, d.button_previous),
        button_next: cn(nav, d.button_next),
        month_caption: cn(
          "flex h-(--cell-size) items-center justify-center font-medium capitalize",
          d.month_caption,
        ),
        caption_label: cn("select-none", d.caption_label),
        month_grid: cn("border-collapse", d.month_grid),
        weekdays: cn("flex", d.weekdays),
        weekday: cn(
          "w-(--cell-size) text-xs font-normal text-muted select-none",
          d.weekday,
        ),
        week: cn("mt-1 flex", d.week),
        day: cn("size-(--cell-size) p-0 text-center", d.day),
        day_button: cn(
          "size-full rounded-control text-sm hover:bg-surface",
          d.day_button,
        ),
        range_start: cn(edge, "rounded-l-control", d.range_start),
        range_end: cn(edge, "rounded-r-control", d.range_end),
        range_middle: cn("bg-surface", d.range_middle),
        selected: cn(d.selected),
        today: cn("[&>button]:font-bold [&>button]:underline", d.today),
        outside: cn("[&>button]:text-muted", d.outside),
        disabled: cn("opacity-50", d.disabled),
        hidden: cn("invisible", d.hidden),
        ...classNames,
      }}
      components={{
        Chevron: ({ orientation }) =>
          orientation === "left" ? (
            <ChevronLeft aria-hidden="true" size={16} />
          ) : (
            <ChevronRight aria-hidden="true" size={16} />
          ),
      }}
      {...props}
    />
  );
}

export { Calendar };
