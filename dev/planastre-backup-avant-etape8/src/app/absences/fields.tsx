"use client";

import { Combobox as ComboboxPrimitive } from "@base-ui/react/combobox";
import { CalendarDays } from "lucide-react";
import { useId, useState } from "react";
import type { DateRange } from "react-day-picker";
import { Button } from "@/components/ui/button";
import { Calendar } from "@/components/ui/calendar";
import {
  Combobox,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxList,
} from "@/components/ui/combobox";
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from "@/components/ui/popover";
import {
  isoToLocalNoon,
  localToIso,
  nextRange,
  type IsoDate,
  type PickedRange,
} from "../../lib/dates.ts";
import { dayLong, rangeLabel } from "../../lib/format.ts";

// Champs du formulaire d'absence. Ils se soumettent comme des champs HTML ordinaires
// (<input type="hidden"> / champ caché du combobox) : la Server Action reçoit les mêmes noms
// qu'avant et revalide tout côté serveur. Sans JavaScript, ces champs ne fonctionnent pas.

/** Période de dates : l'utilisateur choisit un jour (une absence d'un jour) ou deux (début, fin). */
export function DateRangeField({
  label,
  fromName,
  toName,
  defaultFrom,
  defaultTo,
}: {
  label: string;
  fromName: string;
  toName: string;
  defaultFrom: IsoDate;
  defaultTo: IsoDate;
}) {
  const [open, setOpen] = useState(false);
  const [picked, setPicked] = useState<PickedRange>({
    from: defaultFrom,
    to: defaultTo,
  });
  const from = picked.from ?? "";
  // Un seul jour cliqué = absence d’un jour.
  const to = picked.to ?? from;
  const selected: DateRange | undefined = picked.from
    ? {
        from: isoToLocalNoon(picked.from),
        to: isoToLocalNoon(picked.to ?? picked.from),
      }
    : undefined;
  const text = !from
    ? "Choisir une période"
    : from === to
      ? `${dayLong(from)} ${from.slice(0, 4)}`
      : rangeLabel(from, to);

  return (
    <div className="flex flex-col gap-1">
      <span>{label}</span>
      <Popover open={open} onOpenChange={setOpen}>
        <PopoverTrigger
          render={
            <Button type="button" variant="secondary" className="w-fit" />
          }
          aria-label={`${label} : ${text}`}
        >
          <CalendarDays aria-hidden="true" size={16} />
          {text}
        </PopoverTrigger>
        <PopoverContent aria-label="Choisir la période">
          <Calendar
            mode="range"
            selected={selected}
            onDayClick={(day) =>
              setPicked((p) => nextRange(p, localToIso(day)))
            }
            defaultMonth={selected?.from}
          />
          <Button type="button" onClick={() => setOpen(false)} disabled={!from}>
            Valider
          </Button>
        </PopoverContent>
      </Popover>
      <input type="hidden" name={fromName} value={from} />
      <input type="hidden" name={toName} value={to} />
    </div>
  );
}

/** Liste déroulante avec recherche (combobox). Choix obligatoire parmi les options données. */
export function ChoiceField({
  label,
  name,
  options,
  defaultValue,
}: {
  label: string;
  name: string;
  options: { value: string; label: string }[];
  defaultValue: string;
}) {
  const id = useId();
  const items = ComboboxPrimitive.createItems(options, {
    getValue: (o) => o.value,
    getLabel: (o) => o.label,
  });
  return (
    <div className="flex flex-col gap-1">
      <label htmlFor={id}>{label}</label>
      <Combobox items={items} name={name} defaultValue={defaultValue} required>
        {/* aria-label en plus du <label> : liste ouverte, Base UI masque le reste de la page, label compris. */}
        <ComboboxInput id={id} aria-label={label} className="w-60" />
        <ComboboxContent>
          <ComboboxEmpty>Aucun résultat.</ComboboxEmpty>
          <ComboboxList>
            {(o: { value: string; label: string }) => (
              <ComboboxItem key={o.value} value={o.value}>
                {o.label}
              </ComboboxItem>
            )}
          </ComboboxList>
        </ComboboxContent>
      </Combobox>
    </div>
  );
}
