-- Données de départ de chaque test. Noms inventés, aucune donnée réelle.
SET foreign_key_checks = 0;
DELETE FROM attributions; DELETE FROM responsables; DELETE FROM affectations; DELETE FROM fermetures;
DELETE FROM absences; DELETE FROM tma; DELETE FROM users; DELETE FROM roles; DELETE FROM pages; DELETE FROM calendrier;
SET foreign_key_checks = 1;

-- Rôles et droits par page : mêmes valeurs que le site de test au 18/12/2026
INSERT INTO roles (ROLE, NIVEAU) VALUES ('ADMIN', 4), ('UTILISATEUR', 2), ('VISITEUR', 0);
INSERT INTO pages (PAGE, URL, IMAGE, ORDRE, SUPPRIMER, AJOUTER, MODIFIER, FILTRER, SELECTIONNER, VISIBLE, TOUS) VALUES
('Accueil', 'index.php', 'icon-home icon-white', 1, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Absences', 'absence.php', 'icon-plane icon-white', 2, 'UTILISATEUR', 'UTILISATEUR', 'UTILISATEUR', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN'),
('Attributions', 'attributions.php', 'icon-th icon-white', 3, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'ADMIN'),
('Astreintes', 'astreintes.php', 'icon-th icon-white', 4, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Pbastreintes', 'Pbastreintes.php', 'icon-warning-sign icon-white', 5, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Utilisateurs', 'utilisateur.php', 'icon-user icon-white', 6, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN'),
('TMAs', 'tma.php', 'icon-eye-open icon-white', 7, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Affectations', 'affectation.php', 'icon-tag icon-white', 8, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN'),
('Responsables TMA', 'responsables.php', 'icon-star icon-white', 9, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN'),
('Fermetures', 'fermeture.php', 'icon-remove icon-white', 10, 'UTILISATEUR', 'UTILISATEUR', 'UTILISATEUR', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Pages', 'page.php', 'icon-cog icon-white', 11, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Droits', 'droit.php', 'icon-cog icon-white', 12, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Roles', 'role.php', 'icon-cog icon-white', 13, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Calendrier', 'calendrier.php', 'icon-calendar icon-white', 14, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Mot de passe', 'mdp.php', 'icon-lock icon-white', 15, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'ADMIN'),
('A propos', 'version.php', 'icon-info-sign icon-white', 100, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'VISITEUR');

INSERT INTO users (NOM, ROLE, MDP) VALUES
('CHEF', 'ADMIN', MD5('mdp-chef')), ('MARTIN', 'UTILISATEUR', MD5('mdp-martin')),
('DUPONT', 'UTILISATEUR', MD5('mdp-dupont')), ('VISITE', 'VISITEUR', MD5('mdp-visite')),
('DURAND', 'UTILISATEUR', MD5('mdp-durand'));

INSERT INTO tma (TMA, LOGICIEL, VERSION) VALUES ('ALPHA', 'Logiciel A', '1'), ('BETA', 'Logiciel B', '2');
INSERT INTO affectations (NOM, TMA, NIVEAU) VALUES ('MARTIN', 'ALPHA', 1), ('DUPONT', 'ALPHA', 2), ('DUPONT', 'BETA', 1),
('DURAND', 'BETA', 2); -- DURAND n'est pas dans l'équipe de MARTIN (ALPHA)
INSERT INTO responsables (NOM, TMA) VALUES ('CHEF', 'ALPHA'), ('DUPONT', 'BETA');

-- Calendrier complet sur 24 mois : la connexion n'a rien à prolonger
INSERT INTO calendrier (JOUR, FERIE) SELECT CURDATE() - INTERVAL 40 DAY + INTERVAL seq DAY, 0 FROM seq_0_to_800
 WHERE CURDATE() - INTERVAL 40 DAY + INTERVAL seq DAY <= CURDATE() + INTERVAL 24 MONTH;

-- Une absence à venir, non validée, pour chaque utilisateur
INSERT INTO absences (NOM, DATE_ABS, TYPE_ABS, VALID_ABS, SAISI_PAR, MATIN, APRES_MIDI, COMMENTAIRE) VALUES
('MARTIN', DATE_ADD(CURDATE(), INTERVAL 40 DAY), 'Mission', 0, 'MARTIN', 1, 1, 'absence-martin'),
('DUPONT', DATE_ADD(CURDATE(), INTERVAL 41 DAY), 'Mission', 0, 'DUPONT', 1, 1, 'absence-dupont');

-- Une absence passée, validée : le lundi de la semaine dernière (toujours un jour ouvré passé)
INSERT INTO absences (NOM, DATE_ABS, TYPE_ABS, VALID_ABS, SAISI_PAR, MATIN, APRES_MIDI, COMMENTAIRE) VALUES
('MARTIN', CURDATE() - INTERVAL (WEEKDAY(CURDATE()) + 7) DAY, 'Congés', 1, 'MARTIN', 1, 1, 'absence-passee-martin');

-- Une attribution aujourd'hui sur chaque TMA
INSERT INTO attributions (NOM, TMA, JOUR, DEMIJOUR, COMMENTAIRE) VALUES
('MARTIN', 'ALPHA', CURDATE(), 'AM', 'note-alpha'), ('DUPONT', 'BETA', CURDATE(), 'AM', 'note-beta');

-- Semaine de référence des tests d'absences, de planning et d'astreintes : du lundi situé entre J+15 et J+21
-- au dimanche suivant. CasDeTest::jourDeReference() calcule les mêmes dates : garder les deux identiques.
SET @lundi = CURDATE() + INTERVAL (21 - WEEKDAY(CURDATE())) DAY;
-- Mercredi : jour férié (fictif). Jeudi : la TMA ALPHA est fermée.
UPDATE calendrier SET FERIE = 1 WHERE JOUR = @lundi + INTERVAL 2 DAY;
INSERT INTO fermetures (TMA, DATE_FERM) VALUES ('ALPHA', @lundi + INTERVAL 3 DAY);
