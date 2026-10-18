// Bandeau « fériés de l'année suivante absents » (Q8). Pur : la date du jour est injectée.
// Sans férié l'année suivante, un jour férié s'afficherait comme un jour ouvré, avec de
// fausses alertes de couverture.

/** L'année suivante (celle qu'il faut saisir) si aucun férié n'y figure, sinon null. */
export function missingHolidayYear(
  holidayDates: string[],
  today: string,
): number | null {
  const next = Number(today.slice(0, 4)) + 1;
  return holidayDates.some((d) => d.startsWith(`${next}-`)) ? null : next;
}
