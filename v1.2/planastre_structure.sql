-- phpMyAdmin SQL Dump
-- version 3.4.5
-- http://www.phpmyadmin.net
--
-- Client: localhost
-- Généré le : Ven 29 Juin 2012 à 12:53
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
-- Structure de la table `absences`
--

CREATE TABLE IF NOT EXISTS `absences` (
  `NOM` varchar(50) NOT NULL,
  `DATE_ABS` date NOT NULL,
  `TYPE_ABS` text,
  `VALID_ABS` int(11) NOT NULL DEFAULT '0',
  `SAISI_PAR` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`NOM`,`DATE_ABS`),
  KEY `DATE_ABS` (`DATE_ABS`),
  KEY `SAISI_PAR` (`SAISI_PAR`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `affectations`
--

CREATE TABLE IF NOT EXISTS `affectations` (
  `NOM` varchar(50) NOT NULL,
  `TMA` varchar(50) NOT NULL,
  `NIVEAU` int(11) NOT NULL,
  PRIMARY KEY (`NOM`,`TMA`),
  KEY `TMA` (`TMA`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `calendrier`
--

CREATE TABLE IF NOT EXISTS `calendrier` (
  `JOUR` date NOT NULL,
  `FERIE` int(11) NOT NULL,
  PRIMARY KEY (`JOUR`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `fermetures`
--

CREATE TABLE IF NOT EXISTS `fermetures` (
  `TMA` varchar(50) NOT NULL,
  `DATE_FERM` date NOT NULL,
  PRIMARY KEY (`TMA`,`DATE_FERM`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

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

-- --------------------------------------------------------

--
-- Structure de la table `roles`
--

CREATE TABLE IF NOT EXISTS `roles` (
  `ROLE` varchar(50) NOT NULL,
  `NIVEAU` int(11) NOT NULL,
  PRIMARY KEY (`ROLE`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `tma`
--

CREATE TABLE IF NOT EXISTS `tma` (
  `NOM` varchar(50) NOT NULL,
  `LOGICIEL` varchar(50) NOT NULL,
  `VERSION` varchar(50) NOT NULL,
  PRIMARY KEY (`NOM`,`LOGICIEL`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `NOM` varchar(50) NOT NULL,
  `ROLE` varchar(50) NOT NULL,
  `MDP` varchar(50) NOT NULL,
  PRIMARY KEY (`NOM`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Contraintes pour les tables exportées
--

--
-- Contraintes pour la table `absences`
--
ALTER TABLE `absences`
  ADD CONSTRAINT `absences_ibfk_1` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`),
  ADD CONSTRAINT `absences_ibfk_2` FOREIGN KEY (`SAISI_PAR`) REFERENCES `users` (`NOM`);

--
-- Contraintes pour la table `affectations`
--
ALTER TABLE `affectations`
  ADD CONSTRAINT `affectations_ibfk_3` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`) ON UPDATE CASCADE,
  ADD CONSTRAINT `affectations_ibfk_4` FOREIGN KEY (`TMA`) REFERENCES `tma` (`NOM`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `fermetures`
--
ALTER TABLE `fermetures`
  ADD CONSTRAINT `fermetures_ibfk_1` FOREIGN KEY (`TMA`) REFERENCES `tma` (`NOM`);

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
