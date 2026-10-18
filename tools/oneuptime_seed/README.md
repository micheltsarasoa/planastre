# Jeu de données fictif Planastre -> OneUptime

Script `seed.py` : peuple un projet OneUptime (testé sur v14.0.59) avec des données qui imitent Planastre
(7 TMA, 38 personnes, congés d'octobre 2026 à janvier 2027, backups). Tout est fictif.

## Utilisation

La clé API se passe par variable d'environnement, elle n'est écrite nulle part.

```powershell
$env:ONEUPTIME_API_KEY = "<clé API du projet>"
$env:ONEUPTIME_URL = "http://192.168.22.18:5678"   # optionnel, valeur par défaut
python seed.py plan                  # hors ligne : personnes, rotations, congés + contrôle de cohérence
python seed.py seed --only Sanden    # une seule TMA
python seed.py seed                  # toutes les TMA (reprenable : ce qui existe est ignoré)
python seed.py reset-overrides       # supprime puis permet de recréer les congés
python seed.py teardown              # supprime tout ce qui est dans out/manifest.json
```

Sortie : `out/manifest.json` (ids créés + mots de passe) et `out/comptes_demo.csv` (une ligne par affectation).
Ces fichiers contiennent des mots de passe de démo : ne pas les publier tels quels.

## Correspondance Planastre -> OneUptime

| Planastre | OneUptime |
|---|---|
| TMA | Team + On-Call Policy + 2 On-Call Schedules (N1 principal, N2 backup) |
| `affectations.NIVEAU` | Escalation rules : 1 = N1, 2 = N2, 3 = responsable |
| Responsables | Team « Responsables TMA » + dernier niveau d'escalade |
| Absences (congés) | Policy « User Override » : l'absent est redirigé vers un collègue |
| Personnes sur 2 TMA | Même compte membre de 2 teams |

Tout est étiqueté `DEMO-PLANASTRE` (schedules, policies). Les utilisateurs sont `prenom.nom@planastre-demo.example.com`.

## Règles du jeu de congés

- Pics Toussaint (19-30/10) et Noël (21/12-08/01), plus semaines isolées en novembre/janvier et jours seuls.
- Au moins 2 collègues présents à tout moment dans chaque TMA.
- Le remplaçant n'est jamais le N1 ni le N2 de la semaine, et n'est pas lui-même absent (contrôle jour par jour dans `plan`).
- Un congé qui se termine un vendredi couvre le week-end jusqu'au relais du lundi (la rotation est 24/7).

## Limites connues

- **Comptes utilisateurs** : l'API ne permet pas de les supprimer. `teardown` retire teams, membres, schedules, policies et
  overrides, mais les comptes restent (suppression possible depuis l'administration de l'instance, à vérifier côté Master Admin).
  `teardown` complet n'a pas été exécuté ; seul `reset-overrides` (DELETE) l'a été.
- Pas de trou de couverture (équivalent de `Pbastreintes.php`) : un override redirige toujours vers quelqu'un.
- Rotation 24/7 alors que Planastre calcule du lundi au vendredi. Le relais est stocké en UTC (07:00Z) ;
  après le passage à l'heure d'hiver (25/10) vérifier dans le calendrier du schedule s'il s'affiche 09h00 ou 08h00.
