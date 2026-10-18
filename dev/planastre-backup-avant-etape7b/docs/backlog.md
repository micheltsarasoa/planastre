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
- Accueil B en cartes de trous (maquette B).
- Export iCal, notifications, mode écran mural, export PDF.

## Dettes de l'étape 6

- **Modifier une absence** (aujourd'hui : supprimer puis redéclarer). Quand « modifier » arrive : relire `absences.user_id` en base, et si le propriétaire change, **autoriser l'ancien et le nouveau** (`CLAUDE.md`, règle 7). Test « Alice change le propriétaire vers Bob → refus » obligatoire.
- Une absence déclarée un **jour férié** est acceptée (sans effet sur la couverture). Les week-ends d'une période sont ignorés.
- Deux déclarations simultanées sur la même demi-journée : la contrainte UNIQUE de la base refuse la seconde, qui s'affiche comme une erreur générique (pas de message « conflit »).
- Le test de bout en bout utilise Edge (`channel: "msedge"`) : en CI Linux, retirer ce réglage et installer Chromium.
- Le formulaire d’absence (sélecteur de période, listes) **demande JavaScript** ; le reste de l’application fonctionne sans. À reprendre si un poste sans JS devient un besoin.
- Boutons radio « Moment » en HTML natif : à passer en `radio-group` shadcn si le style doit s’aligner.

## Dettes de l'étape 7

- « Pourquoi cette alerte ? » a été tirée du backlog : panneau de la page Alertes (maquette C), sans « Contacter le responsable » (responsables = 2ᵉ tranche).
- Maquette A : l'entrée « TMA et affectations » (section Administration) arrive à l'étape 8. Le bandeau « fériés de l'année suivante absents » (Q8) aussi.
- La pastille « Alertes » (layout) et le bandeau comptent les 14 prochains jours, toutes TMA ; la page Alertes couvre 90 jours. Le layout est revalidé par les actions d'absence ; une absence créée par un autre poste n'apparaît qu'au prochain rechargement.
- Jetons recalés sur les maquettes validées (accent #006399, fonds #f6f7f8 / #0f1113, rouge-ambre-vert de la maquette Jetons) ; nouveau jeton `accent-soft` avec ses paires de contraste.
- Sur téléphone, les trois boutons de thème restent dans le bandeau du haut (la maquette ne montre qu'une pastille de compte).
