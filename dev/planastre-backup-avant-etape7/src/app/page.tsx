import { redirect } from "next/navigation";
import { requireUser } from "../auth/session.ts";

// ponytail: pas de page d’accueil avant l’étape 7 (bandeau des trous) : on arrive sur le planning.
export default async function Home() {
  await requireUser();
  redirect("/planning");
}
