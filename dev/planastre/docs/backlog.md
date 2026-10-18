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
- La pastille « Alertes » (layout) et le bandeau comptent les 14 prochains jours, toutes TMA ; la page Alertes couvre 90 jours. Le layout est revalidé par les actions d'absence ; une absence créée par un autre poste n'apparaît qu'au prochain rechargement.
- Jetons recalés sur les maquettes validées (accent #006399, fonds #f6f7f8 / #0f1113, rouge-ambre-vert de la maquette Jetons) ; nouveau jeton `accent-soft` avec ses paires de contraste.
- Sur téléphone, les trois boutons de thème restent dans le bandeau du haut (la maquette ne montre qu'une pastille de compte).

## Dettes de l'étape 8 (administration)

- **Question au propriétaire** : changer le rôle d'une personne affectée (Utilisateur → Visiteur ou Administrateur) la laisse dans le calcul de couverture, car `loadSnapshot` filtre sur « actif » et pas sur le rôle ; elle ne pourrait plus déclarer d'absence et resterait « disponible » en permanence. Aujourd'hui seule la création d'une affectation exige un utilisateur actif de rôle Utilisateur. Règle à trancher (refuser le changement de rôle tant qu'une affectation court, ou ignorer ces personnes dans le calcul) avant `docs/regles-test.md`.
- **Pas de maquette validée** pour les trois écrans d'administration (TMA et affectations, Utilisateurs, Jours fériés) : ils reprennent les composants des pages validées. La maquette A ne montre que l'entrée « TMA et affectations » ; les deux autres sont des onglets de la page. Sur téléphone, une seule entrée « Admin » dans la barre du bas.
- Pas de suppression de TMA ni d'utilisateur : on renomme une TMA, on désactive un utilisateur (l'historique et les clés étrangères restent intacts). L'e-mail d'un utilisateur ne se modifie pas (clé d'identité pour Entra).
- Chevauchement d'affectations : vérifié puis écrit dans une même transaction, ce qui suffit sous SQLite. Sous SQL Server il faudra un niveau d'isolation SERIALIZABLE (ou un verrou) : à traiter avec le test SQL Server de l'étape 9 (commentaire `ponytail:` dans `src/admin/service.ts`).
- Les jours fériés se saisissent à la main, un par un. Piste : bouton « Pré-remplir l'année » (calcul de Pâques + 10 fériés fixes) si la saisie annuelle gêne.
- La page des affectations liste tout, y compris les périodes terminées (colonne « État ») ; pas de filtre ni de pagination. Les fermetures listées sont celles à venir seulement.
- Une fermeture sur un jour férié est acceptée, et les affectations d'une personne désactivée subsistent : sans effet sur la couverture dans les deux cas.
- Doublons de TMA ou d'e-mail : comparaison sans casse faite dans le code (SQLite compare avec casse, SQL Server sans) ; deux créations simultanées retombent sur la contrainte UNIQUE (erreur générique).
- Barre du bas sur téléphone : avec cinq entrées, « Mes absences » passe sur deux lignes.
- Le bandeau « fériés de l'année suivante absents » s'affiche dès le 1er janvier pour l'année suivante, aux administrateurs seulement, sur toutes les pages.

## Dettes de l'étape 7b (frise C)

- Frise = 2ᵉ onglet du Planning (`?vue=frise`), plage 2 semaines / 1 mois / 90 jours (`?plage=`). Sur téléphone, la liste du planning reste affichée (CLAUDE.md, Interface).
- Panneau « 13 semaines d'un coup d'œil » : cases de 16 px non cliquables (cible < 24 px) ; on navigue par les boutons de semaine. Chaque case en alerte porte « 0 » ou « 1 » et un texte pour lecteur d'écran ; les cases couvertes ne sont que colorées (absence de signal).
- Les cases 0 / 1 du détail sont des liens (cible = colonne entière, ≥ 24 px) vers `?a=` ; « Contacter le responsable » reste en 2ᵉ tranche.
- Trois jetons de niveau (`level-1..3`) ; au-delà du niveau 3, la couleur du niveau 3 est réutilisée.
