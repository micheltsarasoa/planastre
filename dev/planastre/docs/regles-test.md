# Règles de couverture et matrice règle → test

Statut : **validé par le propriétaire le 2026-10-15** (porte Q16). 49 tests passent. Trois bugs volontaires (période ignorée, tri, désactivés) ont été détectés par les tests (vérifié le 2026-10-15).

**Formule** : pour une TMA, un jour et une demi-journée :
personnes dont l'**affectation est en vigueur ce jour-là** − absentes sur cette demi-journée − désactivées = **disponibles**, triées par niveau puis par ordre alphabétique.
Un jour **n'est pas ouvré** (rien n'est calculé) s'il est un week-end, un jour férié, ou un jour de fermeture de cette TMA. S'il n'y a personne de disponible un jour ouvré : c'est un **trou**. Une seule personne disponible : **à surveiller** (case ambre, affichée dès le MVP).

## Décisions du propriétaire

1. Une TMA ouverte **sans personne affectée est un trou** (R16).
2. La case ambre « une seule personne disponible » est **affichée dès le MVP** (le calcul la fournit déjà).
3. Une affectation a une **date de début et une date de fin optionnelle**, toutes deux incluses (R23 à R28). Contrôle des chevauchements pour une même personne et une même TMA : à faire dans l'écran d'administration (étape 8). Le calcul reste sûr même si un chevauchement existe (R27).

## Les cas

« Ancien code » compare avec le PHP (relevé : `Pbastreintes.php` v1.0 et v1.5, `astreintes.php`). **Écart** = comportement volontairement différent.

| ID  | Cas concret (lundi 19 oct. 2026 sauf mention)                   | Résultat attendu                                                              | Ancien code                                                    | Test               |
| --- | --------------------------------------------------------------- | ----------------------------------------------------------------------------- | -------------------------------------------------------------- | ------------------ |
| R01 | Samedi 24 ou dimanche 25 oct.                                   | Fermé (week-end), même avec des personnes affectées                           | v1.0 : filtré. v1.5 : **non filtré** (fausses alertes) → écart | `coverage.test.ts` |
| R02 | Mercredi 11 nov. (férié)                                        | Fermé pour toutes les TMA                                                     | v1.0 et v1.5 : non filtré → écart                              | idem               |
| R03 | Client A fermée lundi                                           | Fermée seulement Client A, seulement ce jour                                  | v1.0 : filtré. v1.5 : non filtré → écart                       | idem               |
| R04 | Férié un samedi / férié + fermeture                             | La raison affichée suit : week-end, puis férié, puis fermeture                | –                                                              | idem               |
| R05 | Alice (niveau 1), Bob (niveau 2), personne absente              | Alice, Bob                                                                    | identique                                                      | idem               |
| R06 | Alice absente lundi **matin**                                   | Matin : Bob. Après-midi : Alice, Bob                                          | `astreintes.php` v1.0 : la retire **toute la journée** → écart | idem               |
| R07 | Alice absente lundi **après-midi**                              | Matin : Alice, Bob. Après-midi : Bob                                          | idem → écart                                                   | idem               |
| R08 | Alice absente toute la journée                                  | Matin et après-midi : Bob                                                     | identique                                                      | idem               |
| R09 | Alice et Bob absents lundi matin                                | Matin : **trou**. Après-midi : Alice, Bob                                     | v1.5 : trou affiché, mais voir R01-R03                         | idem               |
| R10 | Alice absente mardi seulement                                   | Lundi inchangé                                                                | –                                                              | idem               |
| R11 | Trois personnes de même niveau : Zoé, Émile, Ana                | Ana, Émile, Zoé (les accents ne faussent pas l'ordre)                         | non défini → écart                                             | idem               |
| R12 | Un utilisateur désactivé                                        | Exclu du calcul, listé comme « désactivé »                                    | non défini → écart                                             | idem               |
| R13 | Alice affectée à deux TMA, absente                              | Retirée des deux                                                              | –                                                              | idem               |
| R14 | Chloé absente, non affectée à Client A                          | Aucun effet sur Client A                                                      | –                                                              | idem               |
| R15 | Alice absente                                                   | Listée comme indisponible (« absente »), **sans le type** (RTT, maladie…)     | –                                                              | idem               |
| R16 | TMA ouverte sans personne affectée                              | Trou (à valider, question 1)                                                  | non défini                                                     | idem               |
| R17 | TMA inconnue, date inexistante (30 fév.)                        | **Erreur**, jamais un faux « couvert »                                        | –                                                              | idem               |
| R18 | –                                                               | La fonction est pure : elle ne modifie pas ses données                        | –                                                              | idem               |
| R19 | Maladie, temps partiel, mission interne ou externe, RTT, congés | Tout type retire la personne                                                  | v1.5 : toute absence matin/après-midi retire                   | `snapshot.test.ts` |
| R20 | Utilisateur désactivé en base                                   | Exclu                                                                         | –                                                              | idem               |
| R21 | Fenêtre de chargement [du, au]                                  | Seules les absences de la fenêtre sont chargées, bornes incluses              | –                                                              | idem               |
| R22 | Données chargées pour le calcul                                 | Ne contiennent **jamais** le type ni le motif                                 | –                                                              | idem               |
| R23 | Alice affectée à partir du mercredi 21                          | Lundi : absente de la liste. Mercredi : Alice disponible                      | affectations sans dates → écart                                | `coverage.test.ts` |
| R24 | Alice affectée jusqu'au jeudi 22                                | Jeudi : disponible (fin incluse). Vendredi : absente de la liste              | idem → écart                                                   | idem               |
| R25 | Alice quitte Client A le 23 et rejoint Client B le 26           | Client A : jusqu'au 23. Client B : à partir du 26. Jamais dans les deux       | idem → écart                                                   | idem               |
| R26 | Absence saisie avant le début de l'affectation                  | Alice n'apparaît ni disponible ni « absente » avant son arrivée               | –                                                              | idem               |
| R27 | Deux affectations qui se chevauchent (niveaux 2 et 1)           | Alice n'est comptée qu'une fois, au niveau 1                                  | –                                                              | idem               |
| R28 | Chargement d'une fenêtre de dates                               | Les affectations terminées avant ou commencées après la fenêtre sont écartées | –                                                              | `snapshot.test.ts` |
| S01 | Client A, lundi 19                                              | Matin : trou. Après-midi : Alice, Bob                                         | –                                                              | idem               |
| S02 | Client C, mer. 21 / jeu. 22 / ven. 23                           | Mer. : trou matin et après-midi. Jeu. : Gina seule. Ven. : fermée             | –                                                              | idem               |
| S03 | Client B, jeu. 22                                               | Matin : Emma seule. Après-midi : David, Emma                                  | –                                                              | idem               |
| S04 | 11 nov.                                                         | Fermé pour toutes les TMA                                                     | –                                                              | idem               |

## Hors de cette fonction

- **Horizon de 90 jours** et **lundi-vendredi** : c'est l'appelant qui choisit les jours à examiner (étape 7, page Alertes).
- **Une absence saisie un week-end ou un jour férié** est acceptée par la base mais n'a aucun effet (le jour est fermé avant tout calcul).
- **Données en base** : une absence par (personne, date, demi-journée), contrainte UNIQUE testée dans `db.test.ts`. Plus de double comptage possible (défaut de la v1.5).
