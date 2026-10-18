# Backlog (hors MVP)

Toute demande hors périmètre arrive ici, pas dans le code.

- Attributions à la demi-journée (2ᵉ tranche).
- Responsables de TMA (2ᵉ tranche).
- Validation des absences (retirée du MVP).
- SSO Entra ID (avant la production).
- Reprise des données de l'ancienne base (accents).
- Migrations « down » (avant la production).
- Git + forge + relecture humaine (avant la réception IT).
- Pipeline complet : SAST, SBOM, ZAP, secrets.
- Docker, sauvegardes, surveillance, manuel de dépannage.
- CSP stricte à nonce (`proxy.ts`).
- Page « Pourquoi cette alerte ? ».
- Accueil B en cartes de trous (maquette B).
- Export iCal, notifications, mode écran mural, export PDF.

## Dettes de l'étape 6

- **Modifier une absence** (aujourd'hui : supprimer puis redéclarer). Quand « modifier » arrive : relire `absences.user_id` en base, et si le propriétaire change, **autoriser l'ancien et le nouveau** (`CLAUDE.md`, règle 7). Test « Alice change le propriétaire vers Bob → refus » obligatoire.
- Une absence déclarée un **jour férié** est acceptée (sans effet sur la couverture). Les week-ends d'une période sont ignorés.
- Deux déclarations simultanées sur la même demi-journée : la contrainte UNIQUE de la base refuse la seconde, qui s'affiche comme une erreur générique (pas de message « conflit »).
- Le test de bout en bout utilise Edge (`channel: "msedge"`) : en CI Linux, retirer ce réglage et installer Chromium.
- Pas de page d'accueil : `/` renvoie vers le planning jusqu'à l'étape 7 (bandeau des trous).
- Le formulaire d’absence (sélecteur de période, listes) **demande JavaScript** ; le reste de l’application fonctionne sans. À reprendre si un poste sans JS devient un besoin.
- Boutons radio « Moment » en HTML natif : à passer en `radio-group` shadcn si le style doit s’aligner.
