-- Modifications dans la bd : -- 

--Changement des missions en missions externes : --

INSERT INTO absences(NOM,DATE_ABS,TYPE_ABS) VALUES ('ADS','0000-01-01','Mission Interne');
INSERT INTO absences(NOM,DATE_ABS,TYPE_ABS) VALUES ('ADS','0000-01-02','Mission Externe');
UPDATE absences SET TYPE_ABS='Mission Externe' WHERE TYPE_ABS='Mission';

-- Ajout de la table des responsables : --

CREATE TABLE `responsables` (
  `NOM` varchar(50) NOT NULL,
  `TMA` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Index pour la table `responsables`
--
ALTER TABLE `responsables`
  ADD KEY `fk_responsables_nom` (`NOM`),
  ADD KEY `fk_responsables_tma` (`TMA`);

--
-- Contraintes pour la table `responsables`
--
ALTER TABLE `responsables`
  ADD CONSTRAINT `fk_responsables_nom` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_responsables_tma` FOREIGN KEY (`TMA`) REFERENCES `tma` (`TMA`) ON UPDATE CASCADE;
  
-- Ajout des commentaires pour les absences :
ALTER TABLE absences
	ADD COMMENTAIRE varchar(50) DEFAULT NULL;
	
-- Ajout de la table des attributions : --
CREATE TABLE `attributions` (
  `NOM` varchar(50) NOT NULL,
  `TMA` varchar(50) NOT NULL,
  `JOUR` date NOT NULL,
  `DEMIJOUR` varchar(2) NOT NULL,
  `COMMENTAIRE` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Contraintes pour la table `attributions`
--
ALTER TABLE `attributions`
  ADD PRIMARY KEY (`NOM`,`TMA`,`JOUR`,`DEMIJOUR`),
  ADD KEY `fk_attrib_tma` (`TMA`);
  
ALTER TABLE `attributions`
  ADD CONSTRAINT `fk_attrib_tma` FOREIGN KEY (`TMA`) REFERENCES `tma` (`TMA`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attrib_usr` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`) ON UPDATE CASCADE;

--Correction du bug d'affichage des accents (éventuellement)
update absences set type_abs='Conges' where type_abs='Congï¿½s';
update absences set type_abs='Conges' where type_abs='Congés';


-- Supprimer le contenu de la table pages :
delete from pages;

-- Puis ajouter les données suivantes :
INSERT INTO `pages` (`PAGE`, `URL`, `IMAGE`, `ORDRE`, `SUPPRIMER`, `AJOUTER`, `MODIFIER`, `FILTRER`, `SELECTIONNER`, `VISIBLE`, `TOUS`) VALUES
('A propos', 'version.php', 'icon-info-sign icon-white', 100, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'VISITEUR'),
('Absences', 'absence.php', 'icon-plane icon-white', 2, 'UTILISATEUR', 'UTILISATEUR', 'UTILISATEUR', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN'),
('Accueil', 'index.php', 'icon-home icon-white', 1, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Affectations', 'affectation.php', 'icon-tag icon-white', 8, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN'),
('Astreintes', 'astreintes.php', 'icon-th icon-white', 4, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Attributions', 'attributions.php', 'icon-th icon-white', 3, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'ADMIN'),
('Calendrier', 'calendrier.php', 'icon-calendar icon-white', 14, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Droits', 'droit.php', 'icon-cog icon-white', 12, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Fermetures', 'fermeture.php', 'icon-remove icon-white', 10, 'UTILISATEUR', 'UTILISATEUR', 'UTILISATEUR', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Mot de passe', 'mdp.php', 'icon-lock icon-white', 15, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'ADMIN'),
('Pages', 'page.php', 'icon-cog icon-white', 11, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Pbastreintes', 'Pbastreintes.php', 'icon-warning-sign icon-white', 5, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Responsables TMA', 'responsables.php', 'icon-star icon-white', 9, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN'),
('Roles', 'role.php', 'icon-cog icon-white', 13, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('TMAs', 'tma.php', 'icon-eye-open icon-white', 7, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'UTILISATEUR'),
('Utilisateurs', 'utilisateur.php', 'icon-user icon-white', 6, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR', 'ADMIN');
