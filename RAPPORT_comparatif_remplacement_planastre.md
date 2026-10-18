# Remplacer Planastre : quel outil pour quel besoin ?

*Rapport d'étude - remplacement de l'outil Planastre, SPC Consultants – 15 octobre 2026*

---

## En une minute

- **Recommandation : reconstruire Planastre sur des bases modernes (option B), en version resserrée, mais seulement si l'équipe ISI et la direction acceptent les conditions de la section 4** : manuel de dépannage et fiche d'entretien obligatoires, et au moins deux personnes de l'équipe ISI formées.
- Le vrai risque d'un outil « maison » n'est pas technique : c'est l'indisponibilité de la personne qui le connaît. Planastre actuel est déjà dans cette situation.
- Pourquoi : aucun outil du marché étudié ne calcule d'origine, pour chaque TMA, qui est disponible, ni ne signale les demi-journées sans personne.
- Plane ne gère ni absences ni astreintes. OpenProject ne gère que des congés en jours entiers.
- OneUptime sert à *prévenir* quelqu'un pendant un incident : à ajouter plus tard, seulement si ce besoin existe.
- Ce qui changerait l'avis : si « astreinte » veut dire « joignable le soir et le week-end », OneUptime devient central.

---

## Introduction

ISI propose de remplacer Planastre par OpenProject ou Plane. Un autre proposition est qu'OneUptime conviendrait mieux. 5 choix sont comparés ici :

| Option | En deux mots |
|---|---|
| **A** | Garder Planastre tel qu'il est (version 1.5) |
| **B** | Reconstruire Planastre avec des technologies plus actuelles (mêmes fonctionnalités + corrigés défauts + évolutions) |
| **C** | Plane : outil gratuit de suivi de tickets et de projets |
| **D** | OpenProject : outil gratuit de gestion de projets, planning et de temps passés |
| **E** | OneUptime : outil gratuit de surveillance, d'incidents et d'astreinte |

Mots utiles :
- **TMA** (tierce maintenance applicative) : l'équipe qui assure la maintenance de l'application d'un client.
- **Jour-homme** : une journée de travail par une personne.

---

## 1. Ce que fait Planastre aujourd'hui

Application interne qui répond : **« Pour chaque TMA, qui peut s'en occuper aujourd'hui ? »**

Ces fonctionnalités :

1. **Les absences.** Chacun saisit ses absences (matin, après-midi ou journée). Types : Congés, RTT, Maladie, Temps partiel, Mission interne, Mission externe. Les absences doivent peut être validées et avec un commentaire.
2. **Le planning des absences.** Sur la page d'accueil, un grand tableau couvre 3 mois, en couleurs. Week-ends et jours fériés sont grisés. On peut voir son équipe (« Planning Équipe ») ou tout le monde (« Planning Domaine »).
3. **Les affectations** indique quelles personnes travaillent sur quelle TMA, avec un ordre : niveau 1, niveau 2, niveau 3…
4. **L'« astreinte » calculée.** Pour chaque TMA et chaque jour ouvré des 90 prochains jours, Planastre affiche la liste des personnes disponibles, dans l'ordre des niveaux.
5. **Les alertes.** Une page liste en rouge les demi-journées où une TMA n'a personne de disponible.
6. **Les jours de fermeture** propres à chaque TMA (par exemple, un client fermé en août).
7. **Les attributions (depuis v1.5 2021).** Un administrateur ou un responsable de TMA désigne, par demi-journée, qui prend en charge les tickets et ajouter un commentaire. Les dates passées ne sont pas modifiables à l'écran.
8. **Les responsables de TMA** ou superviseurs, voient et gèrent des TMA dont ils font partie.
9. **Les droits.** Trois rôles existent : visiteur, utilisateur, administrateur. Pour chaque page, on règle qui peut voir, ajouter, modifier ou supprimer.
10. **L'administration** : jours fériés, utilisateurs, mots de passe, menu.

### Le point clé : l'astreinte est *calculée*, pas saisie

Dans Planastre, personne ne remplit un tour de garde à la main. L'outil fait un calcul :

> **personnes affectées à la TMA − personnes absentes − jours de fermeture = personnes disponibles, dans l'ordre des niveaux**

Un exemple. On sait quels consultants travaillent dans chaque TMA. On retire ceux qui sont en congé, puis les jours où la TMA est fermée. On obtient, pour chaque jour, la liste de ceux qui peuvent ouvrir. S'il ne reste personne, une alerte rouge s'affiche.

**Pourquoi c'est important pour le choix.** Les outils d'astreinte du marché, comme OneUptime, fonctionnent autrement. On y écrit à l'avance un **tour de rôle** (« Paul cette semaine, Marie la semaine prochaine »). Quand quelqu'un part en congé, on le remplace **à la main**. Ces outils ne savent pas, seuls, qui est en congé. Ce calcul automatique dans Planastre, et c'est son point fort.

Il y a un autre indice. Planastre ne calcule que les jours ouvrés, du lundi au vendredi. Son « astreinte » veut donc dire « qui couvre la TMA en journée », et non « qui est réveillé la nuit ».

### Ce que le code a révéllé

- **Sécurité insuffisante.**
  - Les requêtes envoyées à la base de données sont construites avec ce que tape l'utilisateur, sans protection. Une personne mal intentionnée pourrait lire ou effacer des données.
  - Les mots de passe sont stockés avec une méthode ancienne, sans protection supplémentaire, facile à casser.
  - Le mot de passe de la base de données est écrit en clair dans le code.
- **Dépendance à une technologie abandonnée.** Le code utilise un module de chiffrement (« mcrypt ») retiré du langage PHP depuis la version 7.2. Le serveur tourne donc soit avec une version de PHP qui ne reçoit plus de correctifs de sécurité depuis fin 2019, soit avec ce module réinstallé à part.
- **Code difficile à faire évoluer.** Presque tout tient dans un seul fichier d'environ 4 400 lignes. Il n'y a aucun test automatique et aucun historique des modifications.
- **Défauts de calcul.**
  - La page des demi-journées « problématiques » ne retire ni les jours de fermeture, ni les week-ends, ni les jours fériés. Elle peut donc afficher de fausses alertes.
  - La page « Astreintes » raisonne à la journée : une personne absente seulement le matin disparaît pour toute la journée. La page des alertes, elle, raisonne à la demi-journée. Les deux pages peuvent donc se contredire.
  - Une seconde alerte (« il ne reste qu'une seule personne ») est programmée, mais elle n'est affichée nulle part.
  - Le blocage des dates passées pour les attributions est fait seulement à l'écran, pas au moment de l'enregistrement.

---

## 2. Le tableau de comparaison

**Légende :** ✅ oui, d'origine · 🟡 possible avec effort (réglages, contournement, petit programme maison) ou seulement en partie · ❌ non

| Fonction | A. Planastre actuel | B. Planastre modernisé | C. Plane | D. OpenProject | E. OneUptime |
|---|---|---|---|---|---|
| 1. Saisie des absences à la demi-journée, avec type, validation et commentaire | ✅ | ✅ | ❌ | 🟡 congés en jours entiers seulement, sans type ni validation (depuis août 2026) | ❌ seulement « écarter quelqu'un jusqu'au… » dans un tour de garde |
| 2. Planning visuel des absences (équipe / domaine, 3 mois, couleurs) | ✅ | ✅ | ❌ | 🟡 calendrier annuel *personnel* ; le planning d'équipe est payant et montre les tâches ; affichage des congés : non vérifié | ❌ montre les tours de garde, pas les absences |
| 3. Affectation des personnes aux TMA avec un niveau (1, 2, 3…) | ✅ | ✅ | 🟡 membres d'un projet, sans niveau | 🟡 membres d'un projet, sans niveau | 🟡 un planning par TMA, un « étage » par niveau |
| 4. Astreinte calculée (affectés − absents − fermetures) | ✅ mais à la journée | ✅ | ❌ | ❌ | 🟡 seulement si un programme recopie les absences dans l'outil |
| 5. Alerte « plus personne de disponible » | 🟡 existe, mais calcul faux (voir plus haut) | ✅ | ❌ | ❌ | 🟡 les « trous » sont visibles sur la frise ; pas d'alerte automatique trouvée |
| 6. Jours de fermeture par TMA | ✅ | ✅ | ❌ | ❌ jours non travaillés communs à tous | 🟡 plages horaires par jour de semaine ; dates précises non vérifié |
| 7. Attributions à la demi-journée (qui prend les tickets) | ✅ | ✅ | 🟡 on assigne un ticket, sans notion de demi-journée | 🟡 on assigne une tâche avec des dates | 🟡 « qui remplace » sur un créneau précis |
| 8. Responsables de TMA (superviseurs) | ✅ | ✅ | 🟡 rôle d'administrateur du projet | ✅ rôle sur mesure par projet (version gratuite : non vérifié) | 🟡 équipes et droits par projet |
| 9. Droits par rôle, réglables | ✅ page par page | ✅ (plus simple) | 🟡 rôles fixes ; rôles sur mesure payants | ✅ (version gratuite : non vérifié) | ✅ |
| 10. Jours fériés, utilisateurs, mots de passe | ✅ mais mots de passe mal protégés | ✅ | 🟡 utilisateurs ; jours fériés non | ✅ jours non travaillés, utilisateurs | 🟡 utilisateurs ; jours fériés non vérifié |
| 11. Prévenir quelqu'un quand un incident arrive (appel, SMS, relance) | ❌ | ❌ sauf à le construire | ❌ | ❌ | ✅ c'est son métier |
| 12. Voir son planning dans Outlook / Google Agenda (*) | ❌ | 🟡 à construire (simple) | non vérifié | ✅ pour les calendriers de tâches ; pour les congés, non vérifié | ✅ pour les tours de garde |
| 13. Brancher un programme (interface appelée « API ») | ❌ | ✅ à construire | ✅ | ✅ y compris les congés | ✅ |
| 14. Installation sur nos propres serveurs, gratuitement | ✅ | ✅ | ✅ | ✅ (version gratuite) | ✅ (machine puissante conseillée) |
| 15. Sécurité / maintenance / dépendance technique | ❌ failles connues, technologie abandonnée | 🟡 sain au départ, mais à entretenir nous-mêmes | ✅ mises à jour par l'éditeur, à appliquer (une faille grave corrigée en octobre 2026) | ✅ produit mûr, mises à jour régulières | 🟡 très actif, mais lourd à faire tourner |
| 16. Qui sait réparer, et existe-t-il un manuel de dépannage et d'entretien ? | ❌ aucun manuel dans le dossier (seulement deux notices de 2021 : installation et utilisation) ; seule la personne qui connaît le code sait réparer | 🟡 dépend entièrement de ce qu'on exige à la livraison (section 4) | ✅ documentation publique, éditeur, communauté ; entretien courant à prévoir | ✅ documentation publique détaillée, éditeur ; offre de support payante : non vérifié | 🟡 documentation publique, mais outil lourd qui demande des compétences que l'IT n'a peut-être pas |
| 17. Que se passe-t-il si la personne qui connaît l'outil quitte l'entreprise ? | ❌ le problème existe déjà | 🟡 même risque que A si rien n'est documenté ; fortement réduit avec les conditions de la section 4 | ✅ l'éditeur continue | ✅ l'éditeur continue | ✅ pour l'outil lui-même ; ❌ pour le petit programme maison qu'il faudrait ajouter |

(*) Si l'outil reste sur un serveur interne, seul Outlook installé sur le poste peut lire ce lien d'agenda. Google Agenda et Outlook en ligne vont chercher le lien depuis Internet, ils ne peuvent donc pas l'atteindre.

**Comment lire ce tableau.** Les lignes 1 à 7 sont le cœur du besoin actuel. Seuls A et B y ont surtout des ✅. La ligne 11 est la seule où OneUptime apporte quelque chose qu'aucune autre option ne sait faire. Les lignes 16 et 17 traitent le point le plus sensible pour l'équipe ISI : qui répare, et que devient l'outil si son auteur part (section 4).

---

## 3. Les options une par une

### A. Garder Planastre tel quel

- **Bien :** il fait toutes les fonctions utilisées aujourd'hui. Les équipes le connaissent.
- **Manque :** certaines alertes sont fausses ou absentes. Il ne prévient personne et n'est pas relié aux agendas.
- **Risques : élevés.** Failles de sécurité connues, technologie abandonnée. Le jour où le serveur est mis à jour, l'application risque de s'arrêter. Et aucun manuel de dépannage n'existe : l'équipe ISI ne saurait pas quoi faire.
- **Coût :** faible à court terme, élevé en cas d'incident.
- **Verdict :** à garder seulement le temps de la transition, et protégé (voir les prochaines étapes).

### B. Reconstruire Planastre sur des bases modernes

*Par exemple : un site construit avec Next.js et une base SQL Server, une connexion sécurisée, des requêtes protégées et des tests automatiques.*

- **Bien :** il reprend exactement nos règles (demi-journées, niveaux, fermetures, responsables) et corrige les défauts. Il peut utiliser les comptes de l'entreprise (pas de mot de passe en plus) et publier un lien d'agenda.
- **Manque :** il ne prévient personne par appel ou SMS, sauf si on le construit en plus.
- **Risques :** on recrée un outil maison qui dépend d'une ou deux personnes, comme la version actuelle. C'est le risque qui inquiète le plus l'équipe ISI (section 4) : il baisse beaucoup si on exige la documentation et la formation dès le départ, mais il ne disparaît pas. Le chantier peut aussi déborder si on ajoute des demandes en route.
- **Coût : moyen.** Voici **mon estimation**, prudente, à confirmer par un devis :

| Travail | Jours-homme |
|---|---|
| Cadrage, maquettes des écrans | 3 à 5 |
| Socle : base de données, connexion sécurisée, rôles et droits | 5 à 10 |
| Écrans de gestion simples (utilisateurs, TMA, affectations, responsables, fermetures, jours fériés, absences) | 8 à 15 |
| Les deux grands plannings (absences, attributions) | 8 à 15 |
| Calcul de couverture et alertes, avec tests automatiques | 4 à 8 |
| Reprise des données de l'ancienne base (accents à corriger) | 3 à 6 |
| Tests avec les utilisateurs, corrections | 5 à 10 |
| Mise en service | 2 à 5 |
| Dossier de maintenance (manuel de dépannage, fiche d'entretien, procédure de restauration) et formation de l'équipe ISI | 6 à 10 |
| **Total hors imprévus** | **environ 46 à 85** |
| **Avec une marge de 20 à 30 % pour les imprévus** | **environ 55 à 110** |

Ce chiffre repose sur des **hypothèses** :
- un développeur expérimenté qui connaît la technologie choisie ;
- les mêmes fonctions qu'aujourd'hui, sans nouveauté ;
- trois rôles fixes au lieu du réglage « page par page », ce qui simplifie ;
- environ une quinzaine d'écrans, comme aujourd'hui ;
- pas d'application mobile ;
- deux personnes de l'équipe ISI disponibles pour la formation.

À cela s'ajoutent environ **5 à 10 jours-homme par an** d'entretien (mises à jour de sécurité, petites corrections), à confier à une personne de l'équipe ISI formée, pas seulement au développeur.

### C. Plane

- **Bien :** suivi de tickets et de projets, avec cinq vues (liste, tableau, calendrier, tableur, frise). Gratuit chez nous, sans limite d'utilisateurs.
- **Manque :** tout le cœur du besoin : ni absences, ni disponibilités, ni astreinte, ni jours de fermeture. Les rôles sur mesure sont réservés aux offres payantes.
- **Risques :** il faudrait tout reconstruire à côté. Une faille grave sur les droits, publiée le 5 octobre 2026 et corrigée en version 1.3.0, rappelle qu'il faut appliquer les mises à jour vite.
- **Coût :** gratuit en version libre (offre en ligne : 6 $ ou 13 $ par utilisateur et par mois). Mais l'effort pour couvrir notre besoin serait **élevé**.
- **Verdict :** ne répond pas aux besoins.

### D. OpenProject

- **Bien :** gestion de projets solide, rôles très réglables, calendriers lisibles dans Outlook, interface pour brancher un programme. Depuis août 2026 (version 17.7), chacun peut saisir ses congés, même dans la version gratuite. Un programme peut aussi les saisir pour d'autres.
- **Manque :** pas de demi-journée, pas de type d'absence, pas de validation. Pas de jours de fermeture par TMA (les jours non travaillés sont les mêmes pour tous). Pas de calcul « qui est disponible pour la TMA ».
- **Risques :** un très bon outil de projets, mais notre besoin principal resterait à construire autour.
- **Coût : moyen.** Gratuit sans le planning d'équipe (« Team planner »). Avec lui : à partir de **5,95 € par utilisateur et par mois, minimum 25 utilisateurs**, soit au moins 149 € par mois, environ 1 800 € par an. La gestion des ressources demande l'offre Premium (15,95 €, minimum 100 utilisateurs). Prix publiés par l'éditeur.

### E. OneUptime

- **Bien :** un vrai outil d'astreinte « incident ». Quand une alerte arrive, il appelle ou envoie un SMS à la personne de garde. Si elle ne répond pas dans le délai (30 minutes par défaut), il passe au niveau suivant. Les tours de garde sont faits par « étages » (le premier étage est prévenu d'abord), et la frise montre en orange les moments sans personne.
- **Manque :** il ne connaît pas les congés. Chaque absence doit être recopiée à la main (« écarter jusqu'au… », « qui remplace ? ») ou par un programme. Pas de types d'absence, pas de matin / après-midi, pas de planning des absences, pas d'alerte automatique trouvée quand un trou apparaît.
- **Risques :** grosse plateforme (surveillance, incidents, pages d'état…). Machine conseillée : 16 Go de mémoire et 8 processeurs. C'est beaucoup pour afficher un planning.
- **Coût :** gratuit chez nous (version libre, astreinte incluse) ; offre en ligne « Growth » à 22 $ par utilisateur et par mois. **Effort moyen à élevé :** serveur, réglages par TMA, programme pour recopier les absences.
- **Verdict :** excellent pour *prévenir* quelqu'un pendant un incident. Ce n'est pas ce que fait Planastre aujourd'hui.

---

## 4. Le point qui fait le plus mal à l'équipe ISI : « et si le développeur part ? »

**Le problème, tel que l'équipe ISI le vit.** Une application faite à la main est connue d'une ou deux personnes. Le jour où un bug apparaît, l'équipe ISI n'a pas les ressources pour le corriger. Et personne n'a laissé de manuel de dépannage, ni de document qui dit « voici ce qu'il faut faire régulièrement pour que l'application continue de tourner ». Cette expérience est rapportée par l'équipe ISI. La crainte est plus que justifiée.

**Planastre actuel est déjà dans cette situation.** Dans le dossier du projet, il n'y a que deux notices de 2021 (installation et utilisation). Il n'y a ni manuel de dépannage, ni liste des tâches d'entretien, ni historique des modifications. Le code repose sur une technologie abandonnée. Si le serveur tombe demain, seule une personne qui connaît le code saura quoi faire. Garder Planastre tel quel ne règle donc pas ce problème : il s'aggrave avec le temps.

**Ce que chaque option change**

| Option | Qui répare en cas de bug ? | Qui fournit la documentation ? | Si la personne clé part |
|---|---|---|---|
| A. Planastre actuel | Personne de fiable | Personne (notices de 2021 seulement) | Blocage probable |
| B. Planastre modernisé | L'équipe ISI, si on l'y a préparée | Nous, si on l'exige à la livraison | Risque réduit, mais réel |
| C. Plane | L'éditeur corrige ; nous appliquons les mises à jour | L'éditeur (documentation publique) | Pas de problème pour l'outil |
| D. OpenProject | Idem | Idem | Pas de problème pour l'outil |
| E. OneUptime | Idem, mais l'outil est lourd à faire tourner | Idem | Pas de problème pour l'outil |

Deux remarques pour rester honnêtes :
- **Un outil du marché n'est pas « sans entretien ».** Il faut quand même l'installer, le mettre à jour et le sauvegarder. Exemple : Plane a dû corriger une faille grave en octobre 2026. Sans quelqu'un pour appliquer la mise à jour, le risque revient. La différence, c'est que ces tâches sont décrites par l'éditeur, et que n'importe quel technicien de l'équipe ISI peut les apprendre.
- **Dès qu'on ajoute un « petit programme maison » pour relier deux outils** (scénarios 2 et 3 plus bas), on recrée le même risque, en plus petit. Ce programme devrait suivre les mêmes règles que l'option B.

**Conditions à poser si on construit (option B)**

L'équipe ISI ne « reçoit » l'outil que si tous ces éléments existent :
1. **Un manuel de dépannage**, en français, de forme « ce qu'on voit → cause probable → quoi faire » (par exemple : le site ne répond plus, personne ne peut se connecter, le planning est vide, une alerte paraît fausse).
2. **Une fiche d'entretien dans la durée**, qui répond à « qu'est-ce qu'il faut faire, et à quelle fréquence, pour que l'application continue de fonctionner ? ». Exemples : vérifier chaque semaine que la sauvegarde a bien eu lieu, tester une restauration chaque trimestre, appliquer les mises à jour de sécurité, ajouter les jours fériés de l'année suivante, renouveler le certificat de sécurité du site.
3. **Un schéma simple** : où tourne l'application, où est la base de données, quels comptes existent, où sont rangés les mots de passe (dans un coffre, jamais dans le code).
4. **Une procédure pour tout réinstaller de zéro**, testée par une personne de l'équipe ISI qui n'a pas participé au développement.
5. **Un code rangé dans un dépôt avec historique**, accompagné de tests automatiques, de façon à ce que toute modification soit visible et vérifiable.
6. **Des technologies que l'équipe ISI maîtrise déjà** (langage, base de données, serveurs). Le choix technique doit partir de leurs compétences, pas de la mode. Plus l'application est petite et standard, plus elle est facile à reprendre.
7. **Une passation en pratique** : au moins deux personnes de l'équipe ISI formées, et un test avant la réception. Le développeur regarde, et l'équipe ISI répare toute seule un problème volontairement provoqué.
8. **Une surveillance simple** : un message automatique si le site ne répond plus. OneUptime sait faire cela, mais un outil de surveillance plus léger suffit.
9. **Si le développement est confié à un prestataire** : un contrat qui prévoit une période de garantie et un engagement de support après la livraison.

Ces livrables coûtent du temps : environ 6 à 10 jours-homme dans mon estimation (déjà inclus dans le tableau de l'option B). C'est le prix pour que l'outil survive au départ de son auteur.

**Ce que ce point change à la recommandation**
- L'option B reste la seule qui réponde au besoin. Mais elle cesse d'être « la solution simple » : elle devient **« B, avec ces conditions »**.
- Si l'équipe ISI ou la direction refuse tout outil fait à la main, il ne reste que C, D et E, qui sont maintenus par leurs éditeurs. Aucun ne fait le cœur du besoin. Il faudrait alors renoncer au calcul automatique de la couverture et aux alertes à la demi-journée, ou les faire à la main dans un tableur. C'est un choix à assumer clairement.
- Cette étude n'a pas examiné les logiciels de congés ou de ressources humaines vendus dans le commerce. Ils gèrent les absences, mais pas forcément la couverture par TMA. C'est la piste à étudier si l'on choisit la voie « zéro outil maison ».
- **Il n'y a pas de réponse sans perte** : soit on accepte un outil maison encadré par ces conditions, soit on accepte de perdre des fonctions.

---

## 5. Scénarios de décision

**Scénario 1 – Votre besoin est surtout de savoir qui couvre chaque TMA et de repérer les trous à l'avance (c'est ce que fait Planastre).**
→ **Choisissez B, Planastre modernisé, en version resserrée.** C'est la seule option qui garde le calcul automatique à la demi-journée. Corrigez au passage les défauts de calcul. **À condition d'exiger le dossier de maintenance et la formation décrits dans la section 4.**

**Scénario 2 – Votre besoin est surtout de joindre quelqu'un quand un incident survient (soir, week-end), avec relance automatique si personne ne répond.**
→ **Choisissez OneUptime (E)**, mais pas seul. Il faudra garder un endroit où les absences sont saisies (Planastre modernisé ou un outil RH existant). Il faudra aussi un petit programme qui, chaque nuit, écarte de OneUptime les personnes absentes le lendemain. La possibilité de faire cela par programme n'est pas encore vérifiée. Comptez un essai sur une TMA pilote avant de décider.

**Scénario 3 – Le service informatique adopte de toute façon OpenProject pour les projets de l'entreprise.**
→ **On peut combiner :** les congés sont saisis dans OpenProject (version gratuite), et un petit module maison lit ces congés et les affectations, puis calcule la couverture par TMA. Soyons francs :
- ce petit module, c'est déjà un « mini-Planastre » (environ la moitié de l'effort de l'option B, selon mon estimation) ;
- on perd les demi-journées, les types d'absence et la validation ;
- ce module est lui aussi un outil maison : il demande les mêmes conditions de maintenance que l'option B (section 4).

**Une combinaison plutôt qu'un seul outil ?** Oui, mais seulement si le besoin d'alerte du scénario 2 est réel. Dans ce cas, la bonne combinaison est : **Planastre modernisé (absences et couverture) + OneUptime (alertes et escalade) + un petit programme qui relie les deux.**

Ce programme devrait faire trois choses :
1. recopier chaque soir les absences du lendemain dans OneUptime ;
2. tenir à jour un tour de garde par TMA, avec un étage par niveau ;
3. signaler les écarts entre les deux outils.

Sans besoin d'alerte, trois outils à entretenir pour un département de notre taille, c'est plus compliqué que nécessaire.

---

## 6. Prochaines étapes

1. **Protéger tout de suite Planastre actuel** (1 à 2 jours) : accès seulement depuis le réseau interne, changement du mot de passe de la base, sauvegarde vérifiée. **En parallèle, écrire le manuel de dépannage et la fiche d'entretien de l'application actuelle** (estimation : 3 à 5 jours-homme). Même si on la remplace, c'est la première preuve que l'équipe ISI peut reprendre un outil.
2. **Faire trancher la question 1 ci-dessous** par la direction, avant tout achat ou tout développement.
3. **Organiser un atelier d'une demi-journée** avec 3 ou 4 utilisateurs réguliers, pour lister ce qui sert vraiment. Par exemple : le réglage des droits page par page est-il utile ? La vue « Domaine » ?
4. **Si l'option B est retenue :** demander un devis détaillé et une maquette des deux plannings (environ 5 jours), puis décider sur cette base. Le devis doit inclure le dossier de maintenance et la formation de la section 4.
5. **Si l'alerte d'incident est un vrai besoin :** tester OneUptime en version gratuite, sur un serveur de test, avec une TMA pilote pendant un mois. Vérifier en particulier qu'un programme peut écarter automatiquement une personne absente.

### Quatre questions à trancher par la direction

1. **Que veut dire « astreinte » chez nous ?** Être présent pour une TMA pendant les heures de bureau ? Ou être joignable et alerté le soir et le week-end ?
2. **Les congés sont-ils déjà saisis ailleurs** (outil RH, paie) ? Si oui, le nouvel outil doit-il les reprendre automatiquement plutôt que de les faire saisir une deuxième fois ?
3. **Acceptons-nous de garder un outil maison ?** Si oui, avec quel budget d'entretien annuel, avec au moins deux personnes de l'équipe ISI capables de le maintenir, et en exigeant les livrables de la section 4 avant de le réceptionner ? Si non, quelles fonctions acceptons-nous de perdre ?
4. **Quelles technologies l'équipe ISI maîtrise-t-elle déjà** (langage, base de données, serveurs) ? Le choix technique de l'option B doit en partir.

---

## 7. Sources

**Planastre (analyse du code, dossier du projet)**
- `CLAUDE.md` (racine du projet) ; `V1.5 WSE 2021/Package_Migration/Maj_Fichiers/astreintes.php`, `Pbastreintes.php`, `attributions.php`, `index.php`, `objet.class.php` ; `Maj_BDD/Maj_BDD.sql` ; `README/Installation_Packages_Planastre.docx` et `README/Notice_Utilisation.docx` (8 janvier 2021).

**PHP**
- Fin de support des versions de PHP : https://www.php.net/eol.php
- Retrait du module mcrypt en PHP 7.2 : https://www.php.net/intro.mcrypt.php

**Plane**
- Éditions et licences (version libre AGPL v3, version commerciale) : https://developers.plane.so/self-hosting/editions-and-versions
- Contenu de la version libre (sans limite d'utilisateurs, API, webhooks) : https://plane.so/open-source
- Prix et fonctions par offre : https://plane.so/pricing
- Les cinq vues (liste, tableau, calendrier, tableur, frise) : https://docs.plane.so/core-concepts/issues/layouts
- Rôles et droits : https://docs.plane.so/roles-and-permissions/overview
- Faille de droits corrigée en 1.3.0 (publiée le 5 octobre 2026) : https://app.opencve.io/cve/CVE-2026-105634

**OpenProject**
- Prix et éditions (Basic 5,95 €, minimum 25 utilisateurs ; Premium 15,95 €, minimum 100) : https://www.openproject.org/pricing/
- Team planner, module payant : https://www.openproject.org/docs/user-guide/team-planner/
- Saisie des horaires et des congés : https://www.openproject.org/docs/user-guide/account-settings/schedule-and-availability/
- API des horaires et des congés (dates entières, droits) : https://www.openproject.org/docs/api/endpoints/user-working-times/
- Version 17.7 (5 août 2026) : horaires pour toutes les offres, gestion des ressources en Premium : https://www.openproject.org/blog/openproject-17-7-release/ et https://www.openproject.org/blog/resource-management-capacity-planning/
- Jours non travaillés communs à toute l'installation : https://www.openproject.org/docs/system-admin-guide/calendars-and-dates/
- Rôles et droits : https://www.openproject.org/docs/system-admin-guide/users-permissions/roles-permissions/
- Abonnement des calendriers (iCalendar) : https://www.openproject.org/docs/user-guide/calendar/ et https://www.openproject.org/docs/user-guide/calendar/calendar-faq/
- Installation sur nos serveurs (Docker) : https://www.openproject.org/docs/installation-and-operations/installation/docker/

**OneUptime**
- Tours de garde, étages, « écarter jusqu'au… », remplaçant, offre Growth : https://oneuptime.com/docs/en/on-call/schedules
- Niveaux d'escalade, délai, relance : https://oneuptime.com/docs/en/on-call/escalation-rules
- Frise et trous de couverture : https://oneuptime.com/docs/en/on-call/schedule-timeline
- Flux d'agenda (Outlook, Google, Apple) : https://oneuptime.com/docs/en/on-call/calendar-feeds
- Remplacements temporaires (article de l'éditeur, version 12.0.33) : https://oneuptime.com/blog/post/2026-09-06-oneuptime-on-call-rotations-escalations/view
- Présentation de l'astreinte (appel, SMS, Teams, API) : https://oneuptime.com/product/on-call
- Prix (Growth 22 $ par utilisateur et par mois ; version libre Apache 2.0 gratuite) : https://oneuptime.com/pricing
- Version libre et version Entreprise : https://oneuptime.com/enterprise/self-hosted
- Installation et machine conseillée (16 Go, 8 processeurs) : https://oneuptime.com/docs/en/installation/docker-compose
- Équipes et droits : https://oneuptime.com/docs/permissions/index

---

## 8. Ce qui n'a pas pu être vérifié

- **OneUptime :**
  - le détail de la fonction « vacances / absent du bureau » citée sur sa page de présentation ;
  - la prise en compte des jours fériés et des dates de fermeture précises ;
  - la possibilité de créer par programme un remplacement ou un « écarter jusqu'au… » (l'interface existe pour les tours de garde et leurs étages, mais elle n'a pas été confirmée pour les remplacements) ;
  - les offres en ligne qui incluent l'escalade (le tableau de prix n'a pas pu être lu entièrement).
- **Plane :**
  - l'existence d'un lien d'agenda pour Outlook ou Google ;
  - le prix de la version commerciale installée chez nous.
- **OpenProject :**
  - la présence des rôles sur mesure dans la version gratuite (aucune mention « payant » dans la documentation, mais pas de confirmation écrite) ;
  - l'affichage des congés personnels dans le planning d'équipe ;
  - la saisie des congés d'une autre personne depuis l'écran (confirmée seulement par programme) ;
  - leur export vers Outlook.
- **Notre propre situation :**
  - le nombre exact d'utilisateurs (tous les prix « par utilisateur » en dépendent) ;
  - l'existence d'un outil RH de congés ;
  - la version de PHP réellement installée sur le serveur de Planastre.
- **L'expérience de l'équipe ISI** décrite en section 4 (applications maison sans manuel de dépannage ni document d'entretien) vient du témoignage du demandeur, pas d'une source publique.
- **L'offre de support payante** de chaque éditeur (Plane, OpenProject, OneUptime) n'a pas été étudiée.
- **L'estimation de l'option B** est la mienne. Elle n'a pas été confrontée à un devis.
