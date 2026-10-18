# Glossaire

Mots métier gardés tels quels dans l'interface et la documentation. Le code utilise l'anglais (voir correspondance).

| Mot métier           | Sens                                                                                              | Dans le code                       |
| -------------------- | ------------------------------------------------------------------------------------------------- | ---------------------------------- |
| **TMA**              | Tierce maintenance applicative : l'équipe qui assure la maintenance de l'application d'un client. | `tma`                              |
| **Affectation**      | Rattachement d'une personne à une TMA, avec un **niveau** (1, 2, 3…) qui fixe l'ordre d'appel.    | `assignment`, `level`              |
| **Absence**          | Indisponibilité d'une personne sur une demi-journée (congés, RTT, mission, temps partiel).        | `absence`                          |
| **Demi-journée**     | Matin ou après-midi. Une journée = deux demi-journées.                                            | `period`: `MORNING` \| `AFTERNOON` |
| **Fermeture**        | Jour où une TMA n'est pas ouverte (ex. client fermé en août).                                     | `closure`                          |
| **Jour férié**       | Jour non ouvré commun à tous. À saisir chaque année.                                              | `holiday`                          |
| **Couverture**       | Pour une TMA et une demi-journée : personnes affectées − absentes, dans l'ordre des niveaux.      | `coverage`                         |
| **Astreinte**        | Dans Planastre : « qui couvre la TMA en journée » (calculé), pas une garde de nuit.               | `onCall` (vue de la couverture)    |
| **Trou**             | Demi-journée où une TMA n'a personne de disponible.                                               | `gap`                              |
| **Domaine / Équipe** | Planning de tout le monde / de ses propres TMA.                                                   | `scope`: `DOMAIN` \| `TEAM`        |
