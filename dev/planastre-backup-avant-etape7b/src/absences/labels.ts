// Vocabulaire des absences (interface en français). `short` = lettre de la grille.
export const ABSENCE_TYPES = [
  "LEAVE",
  "RTT",
  "SICK",
  "PART_TIME",
  "MISSION_INTERNAL",
  "MISSION_EXTERNAL",
] as const;
export type AbsenceKind = (typeof ABSENCE_TYPES)[number];

export const ABSENCE_LABEL: Record<
  AbsenceKind,
  { label: string; short: string }
> = {
  LEAVE: { label: "Congés", short: "C" },
  RTT: { label: "RTT", short: "R" },
  SICK: { label: "Maladie", short: "S" },
  PART_TIME: { label: "Temps partiel", short: "T" },
  MISSION_INTERNAL: { label: "Mission interne", short: "Mi" },
  MISSION_EXTERNAL: { label: "Mission externe", short: "Me" },
};

export const MOMENTS = ["FULL", "MORNING", "AFTERNOON"] as const;
export type Moment = (typeof MOMENTS)[number];
export const MOMENT_LABEL: Record<Moment, string> = {
  FULL: "Journée",
  MORNING: "Matin",
  AFTERNOON: "Après-midi",
};
