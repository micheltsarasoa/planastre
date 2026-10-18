-- phpMyAdmin SQL Dump
-- version 3.4.5
-- http://www.phpmyadmin.net
--
-- Client: localhost
-- Généré le : Jeu 10 Mai 2012 à 16:32
-- Version du serveur: 5.5.16
-- Version de PHP: 5.3.8

SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;

--
-- Base de données: `planastre`
--

-- --------------------------------------------------------

--
-- Structure de la table `pages`
--

CREATE TABLE IF NOT EXISTS `pages` (
  `PAGE` varchar(50) NOT NULL,
  `URL` varchar(100) DEFAULT NULL,
  `IMAGE` varchar(50) DEFAULT NULL,
  `ORDRE` int(11) DEFAULT NULL,
  `SUPPRIMER` varchar(50) DEFAULT NULL,
  `AJOUTER` varchar(50) DEFAULT NULL,
  `MODIFIER` varchar(50) DEFAULT NULL,
  `FILTRER` varchar(50) DEFAULT NULL,
  `SELECTIONNER` varchar(50) DEFAULT NULL,
  `VISIBLE` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`PAGE`),
  UNIQUE KEY `URL` (`URL`),
  KEY `SUPPRIMER` (`SUPPRIMER`),
  KEY `AJOUTER` (`AJOUTER`),
  KEY `MODIFIER` (`MODIFIER`),
  KEY `FILTRER` (`FILTRER`),
  KEY `SELECTIONNER` (`SELECTIONNER`),
  KEY `VISIBLE` (`VISIBLE`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Contenu de la table `pages`
--

INSERT INTO `pages` (`PAGE`, `URL`, `IMAGE`, `ORDRE`, `SUPPRIMER`, `AJOUTER`, `MODIFIER`, `FILTRER`, `SELECTIONNER`, `VISIBLE`) VALUES
('A propos', 'version.php', 'icon-info-sign icon-white', 100, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Absences', 'absence.php', 'icon-plane icon-white', 3, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Accueil', 'index.php', 'icon-home icon-white', 1, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Affectations', 'affectation.php', 'icon-tag icon-white', 4, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Astreintes', 'astreintes.php', 'icon-list-alt icon-white', 8, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Calendrier', 'calendrier.php', 'icon-calendar icon-white', 7, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Droits', 'droit.php', 'icon-home icon-white', 11, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Fermetures', 'fermeture.php', 'icon-lock icon-white', 6, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Pages', 'page.php', 'icon-home icon-white', 12, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Pbastreintes', 'Pbastreintes.php', 'icon-warning-sign icon-white', 9, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Roles', 'role.php', 'icon-home icon-white', 10, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('TMAs', 'tma.php', 'icon-eye-open icon-white', 5, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Utilisateurs', 'utilisateur.php', 'icon-user icon-white', 2, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR');

--
-- Contraintes pour les tables exportées
--

--
-- Contraintes pour la table `pages`
--
ALTER TABLE `pages`
  ADD CONSTRAINT `pages_ibfk_1` FOREIGN KEY (`SUPPRIMER`) REFERENCES `roles` (`ROLE`),
  ADD CONSTRAINT `pages_ibfk_2` FOREIGN KEY (`AJOUTER`) REFERENCES `roles` (`ROLE`),
  ADD CONSTRAINT `pages_ibfk_3` FOREIGN KEY (`MODIFIER`) REFERENCES `roles` (`ROLE`),
  ADD CONSTRAINT `pages_ibfk_4` FOREIGN KEY (`FILTRER`) REFERENCES `roles` (`ROLE`),
  ADD CONSTRAINT `pages_ibfk_5` FOREIGN KEY (`SELECTIONNER`) REFERENCES `roles` (`ROLE`),
  ADD CONSTRAINT `pages_ibfk_6` FOREIGN KEY (`VISIBLE`) REFERENCES `roles` (`ROLE`);

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
