-- phpMyAdmin SQL Dump
-- version 3.4.5
-- http://www.phpmyadmin.net
--
-- Client: localhost
-- Généré le : Ven 29 Juin 2012 à 13:17
-- Version du serveur: 5.5.16
-- Version de PHP: 5.3.8

SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;

--
-- Base de données: `testplanastre`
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

--
-- Contenu de la table `absences`
--

INSERT INTO `absences` (`NOM`, `DATE_ABS`, `TYPE_ABS`, `VALID_ABS`, `SAISI_PAR`) VALUES
('AM', '2010-01-01', 'Congés', 1, NULL),
('AM', '2012-02-04', 'Congés', 1, NULL),
('AM', '2012-02-05', 'Congés', 0, NULL),
('AM', '2012-03-22', 'Congés', 0, NULL),
('AM', '2012-03-29', 'Mission', 1, NULL),
('AM', '2012-03-30', 'Mission', 1, NULL),
('AM', '2012-04-03', 'Mission', 1, NULL),
('AM', '2012-04-04', 'Mission', 1, NULL),
('AM', '2012-04-05', 'Mission', 1, NULL),
('AM', '2012-04-16', 'RTT', 1, NULL),
('AM', '2012-04-30', 'RTT', 1, NULL),
('AM', '2012-05-14', 'RTT', 1, NULL),
('AM', '2012-05-15', 'RTT', 1, NULL),
('AM', '2012-05-16', 'RTT', 1, NULL),
('AM', '2012-05-18', 'RTT', 1, NULL),
('AM', '2012-05-29', 'Congés', 0, 'MGRR'),
('BMU', '2012-03-30', 'RTT', 0, NULL),
('EBT', '2012-04-03', 'Mission', 1, NULL),
('EBT', '2012-04-04', 'Mission', 1, NULL),
('EBT', '2012-04-05', 'Mission', 1, NULL),
('EBT', '2012-05-18', 'RTT', 0, NULL),
('ELC', '2012-03-27', 'Mission', 1, NULL),
('ELC', '2012-03-28', 'Mission', 1, NULL),
('ELC', '2012-06-20', 'Congés', 0, 'MGRR'),
('FM', '2012-04-25', 'RTT', 1, NULL),
('FM', '2012-04-26', 'Mission', 1, NULL),
('FM', '2012-04-30', 'Congés', 1, NULL),
('FM', '2012-05-07', 'Congés', 1, NULL),
('FM', '2012-05-14', 'Mission', 1, NULL),
('FM', '2012-05-15', 'Mission', 1, NULL),
('FM', '2012-05-16', 'Mission', 1, NULL),
('FM', '2012-05-18', 'Congés', 1, NULL),
('FM', '2012-06-26', 'Mission', 1, NULL),
('FM', '2012-06-27', 'Mission', 1, NULL),
('FM', '2012-06-28', 'Mission', 1, NULL),
('FM', '2012-06-29', 'Mission', 1, NULL),
('MBN', '2012-03-27', 'Mission', 1, NULL),
('MBN', '2012-03-28', 'Mission', 1, NULL),
('MBN', '2012-04-03', 'Mission', 1, NULL),
('MBN', '2012-04-04', 'Mission', 1, NULL),
('MBN', '2012-05-18', 'RTT', 0, NULL),
('MGRR', '2012-03-30', 'Congés', 1, NULL),
('MGRR', '2012-04-23', 'Congés', 1, NULL),
('MGRR', '2012-04-24', 'Congés', 1, NULL),
('MGRR', '2012-04-25', 'Congés', 1, NULL),
('MGRR', '2012-04-26', 'Congés', 1, NULL),
('MGRR', '2012-04-27', 'Congés', 1, NULL),
('MGRR', '2012-04-30', 'Congés', 1, NULL),
('MGRR', '2012-05-02', 'Congés', 1, NULL),
('MGRR', '2012-05-03', 'Congés', 1, NULL),
('MGRR', '2012-05-04', 'Congés', 1, NULL),
('MGRR', '2012-06-12', 'Congés', 1, 'MGRR'),
('MGRR', '2012-06-13', 'RTT', 0, 'MGRR'),
('MGRR', '2012-06-15', 'Mission', 0, 'MGRR'),
('MGRR', '2012-06-19', 'Congés', 0, 'MGRR'),
('MGRR2', '2012-06-12', 'RTT', 1, 'MGRR'),
('MGRR2', '2012-06-13', 'RTT', 1, 'MGRR'),
('MME', '2012-04-03', 'Mission', 1, NULL),
('MME', '2012-04-04', 'Mission', 1, NULL),
('MME', '2012-04-05', 'Mission', 1, NULL),
('MME', '2012-04-11', 'Mission', 1, NULL),
('MME', '2012-04-12', 'Mission', 1, NULL),
('MME', '2012-04-18', 'Mission', 1, NULL),
('MME', '2012-04-25', 'Mission', 1, NULL),
('MME', '2012-04-26', 'Mission', 1, NULL),
('MME', '2012-04-30', 'Congés', 1, NULL),
('MME', '2012-05-02', 'Congés', 1, NULL),
('MME', '2012-05-03', 'Congés', 1, NULL),
('MME', '2012-05-04', 'Congés', 1, NULL),
('MME', '2012-05-07', 'Congés', 1, NULL),
('MME', '2012-05-14', 'Mission', 1, NULL),
('MME', '2012-05-15', 'Mission', 1, NULL),
('MME', '2012-05-23', 'Mission', 1, NULL),
('MME', '2012-05-24', 'Mission', 1, NULL),
('MME', '2012-05-30', 'Mission', 1, NULL),
('MME', '2012-05-31', 'Mission', 1, NULL),
('MME', '2012-06-06', 'Mission', 1, NULL),
('MME', '2012-06-07', 'Mission', 1, NULL),
('MME', '2012-06-14', 'Mission', 1, NULL),
('MME', '2012-06-20', 'Mission', 1, NULL),
('MME', '2012-06-21', 'Mission', 1, NULL),
('MME', '2012-06-27', 'Mission', 1, NULL),
('MME', '2012-06-28', 'Mission', 1, NULL),
('MME', '2012-07-04', 'Mission', 1, NULL),
('MME', '2012-07-05', 'Mission', 1, NULL),
('MME', '2012-07-10', 'Mission', 1, NULL),
('MTT', '2012-03-28', 'Mission', 1, NULL),
('MTT', '2012-03-29', 'Mission', 1, NULL),
('MTT', '2012-03-30', 'Mission', 1, NULL),
('MTT', '2012-04-03', 'Mission', 1, NULL),
('MTT', '2012-04-04', 'Mission', 1, NULL),
('MTT', '2012-04-05', 'Mission', 1, NULL),
('MTT', '2012-04-06', 'RTT', 1, NULL),
('MTT', '2012-04-13', 'RTT', 1, NULL),
('PZ', '2012-03-28', 'Temps Partiel', 1, NULL),
('PZ', '2012-04-02', 'Mission', 1, NULL),
('PZ', '2012-04-04', 'Temps Partiel', 1, NULL),
('PZ', '2012-04-11', 'Temps Partiel', 1, NULL),
('PZ', '2012-04-16', 'Congés', 1, NULL),
('PZ', '2012-04-17', 'Congés', 1, NULL),
('PZ', '2012-04-18', 'Temps Partiel', 1, NULL),
('PZ', '2012-04-19', 'Congés', 1, NULL),
('PZ', '2012-04-20', 'Congés', 1, NULL),
('PZ', '2012-04-25', 'Temps Partiel', 1, NULL),
('PZ', '2012-05-02', 'Temps Partiel', 1, NULL),
('PZ', '2012-05-07', 'Congés', 0, NULL),
('PZ', '2012-05-09', 'Temps Partiel', 1, NULL),
('PZ', '2012-05-16', 'Temps Partiel', 1, NULL),
('PZ', '2012-05-18', 'Congés', 0, NULL),
('PZ', '2012-05-23', 'Temps Partiel', 1, NULL),
('PZ', '2012-05-30', 'Temps Partiel', 1, NULL),
('PZ', '2012-06-01', 'Mission', 1, NULL),
('PZ', '2012-06-06', 'Temps Partiel', 1, NULL),
('PZ', '2012-06-13', 'Temps Partiel', 1, NULL),
('PZ', '2012-06-20', 'Temps Partiel', 1, NULL),
('PZ', '2012-06-27', 'Temps Partiel', 1, NULL),
('PZ', '2012-07-02', 'Mission', 1, NULL),
('PZ', '2012-10-01', 'Mission', 1, NULL),
('PZ', '2012-12-03', 'Mission', 1, NULL),
('YC', '2012-06-04', 'Congés', 0, 'YC'),
('YC', '2012-06-05', 'RTT', 0, 'YC'),
('YC', '2012-06-06', 'RTT', 0, 'YC'),
('YC', '2012-06-26', 'Mission', 0, 'YC'),
('YMN', '2012-03-27', 'Mission', 1, NULL),
('YMN', '2012-04-10', 'RTT', 1, NULL),
('YMN', '2012-04-23', 'RTT', 1, NULL),
('YMN', '2012-04-30', 'RTT', 1, NULL),
('YMN', '2012-05-07', 'Congés', 1, NULL),
('YMN', '2012-05-09', 'Congés', 1, NULL),
('YMN', '2012-05-10', 'Congés', 1, NULL),
('YMN', '2012-05-11', 'Congés', 1, NULL),
('YMN', '2012-05-18', 'Congés', 1, NULL),
('YMN', '2012-05-29', 'Congés', 1, NULL),
('YMN', '2012-09-13', 'Congés', 1, NULL),
('YMN', '2012-09-14', 'Congés', 1, NULL);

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

--
-- Contenu de la table `affectations`
--

INSERT INTO `affectations` (`NOM`, `TMA`, `NIVEAU`) VALUES
('AM', 'LOREAL EPISKIN', 1),
('AM', 'LOREAL EWB R&I', 1),
('AM', 'LOREAL LIMS', 1),
('BMU', 'AXENS', 1),
('BMU', 'IFP N2', 2),
('BMU', 'IFP N3', 1),
('BMU', 'STALLERGENES', 1),
('EBT', 'ARKEMA', 1),
('EBT', 'BUTACHIMIE', 2),
('EBT', 'LIMAGRAIN', 1),
('EBT', 'PERNOD', 2),
('EBT', 'STALLERGENES', 2),
('ELC', 'APAVE', 2),
('ELC', 'BUTACHIMIE', 1),
('ELC', 'LIMAGRAIN', 1),
('ELC', 'PERNOD', 1),
('FM', 'MICHELIN QMP', 2),
('JBD', 'MICHELIN QMP', 1),
('MBN', 'ARKEMA', 1),
('MBN', 'IFP N2', 1),
('MBN', 'MICHELIN QMP', 1),
('MBN', 'PERNOD', 1),
('MGRR', 'APAVE', 2),
('MGRR', 'IFP N2', 1),
('MME', 'APAVE', 2),
('MME', 'LIMAGRAIN', 2),
('MTT', 'LOREAL EWB R&I', 1),
('POD', 'APAVE', 1),
('POD', 'AXENS', 2),
('POD', 'IFP N2', 2),
('POD', 'IFP N3', 1),
('POD', 'LIMAGRAIN', 2),
('POD', 'STALLERGENES', 1),
('PZ', 'ARKEMA', 2),
('RV', 'LOREAL EPISKIN', 2),
('RV', 'LOREAL EWB R&I', 2),
('RV', 'LOREAL LIMS', 2),
('YMN', 'LOREAL EPISKIN', 1),
('YMN', 'LOREAL EWB R&I', 1),
('YMN', 'LOREAL LIMS', 1);

-- --------------------------------------------------------

--
-- Structure de la table `calendrier`
--

CREATE TABLE IF NOT EXISTS `calendrier` (
  `JOUR` date NOT NULL,
  `FERIE` int(11) NOT NULL,
  PRIMARY KEY (`JOUR`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Contenu de la table `calendrier`
--

INSERT INTO `calendrier` (`JOUR`, `FERIE`) VALUES
('2012-03-18', 0),
('2012-03-19', 0),
('2012-03-20', 0),
('2012-03-21', 0),
('2012-03-22', 0),
('2012-03-23', 0),
('2012-03-24', 0),
('2012-03-25', 0),
('2012-03-26', 0),
('2012-03-27', 0),
('2012-03-28', 0),
('2012-03-29', 0),
('2012-03-30', 0),
('2012-03-31', 0),
('2012-04-01', 0),
('2012-04-02', 0),
('2012-04-03', 0),
('2012-04-04', 0),
('2012-04-05', 0),
('2012-04-06', 0),
('2012-04-07', 0),
('2012-04-08', 0),
('2012-04-09', 1),
('2012-04-10', 0),
('2012-04-11', 0),
('2012-04-12', 0),
('2012-04-13', 0),
('2012-04-14', 0),
('2012-04-15', 0),
('2012-04-16', 0),
('2012-04-17', 0),
('2012-04-18', 0),
('2012-04-19', 0),
('2012-04-20', 0),
('2012-04-21', 0),
('2012-04-22', 0),
('2012-04-23', 0),
('2012-04-24', 0),
('2012-04-25', 0),
('2012-04-26', 0),
('2012-04-27', 0),
('2012-04-28', 0),
('2012-04-29', 0),
('2012-04-30', 0),
('2012-05-01', 1),
('2012-05-02', 0),
('2012-05-03', 0),
('2012-05-04', 0),
('2012-05-05', 0),
('2012-05-06', 0),
('2012-05-07', 0),
('2012-05-08', 1),
('2012-05-09', 0),
('2012-05-10', 0),
('2012-05-11', 0),
('2012-05-12', 0),
('2012-05-13', 0),
('2012-05-14', 0),
('2012-05-15', 0),
('2012-05-16', 0),
('2012-05-17', 0),
('2012-05-18', 1),
('2012-05-19', 0),
('2012-05-20', 0),
('2012-05-21', 0),
('2012-05-22', 0),
('2012-05-23', 0),
('2012-05-24', 0),
('2012-05-25', 0),
('2012-05-26', 0),
('2012-05-27', 0),
('2012-05-28', 0),
('2012-05-29', 0),
('2012-05-30', 0),
('2012-05-31', 0),
('2012-06-01', 0),
('2012-06-02', 0),
('2012-06-03', 0),
('2012-06-04', 0),
('2012-06-05', 0),
('2012-06-06', 0),
('2012-06-07', 0),
('2012-06-08', 0),
('2012-06-09', 0),
('2012-06-10', 0),
('2012-06-11', 0),
('2012-06-12', 0),
('2012-06-13', 0),
('2012-06-14', 0),
('2012-06-15', 0),
('2012-06-16', 0),
('2012-06-17', 0),
('2012-06-18', 0),
('2012-06-19', 0),
('2012-06-20', 0),
('2012-06-21', 0),
('2012-06-22', 0),
('2012-06-23', 0),
('2012-06-24', 0),
('2012-06-25', 0),
('2012-06-26', 0),
('2012-06-27', 0),
('2012-06-28', 0),
('2012-06-29', 0),
('2012-06-30', 0),
('2012-07-01', 0),
('2012-07-02', 0),
('2012-07-03', 0),
('2012-07-04', 0),
('2012-07-05', 0),
('2012-07-06', 0),
('2012-07-07', 0),
('2012-07-08', 0),
('2012-07-09', 0),
('2012-07-10', 0),
('2012-07-11', 0),
('2012-07-12', 0),
('2012-07-13', 0),
('2012-07-14', 0),
('2012-07-15', 0),
('2012-07-16', 0),
('2012-07-17', 0),
('2012-07-18', 0),
('2012-07-19', 0),
('2012-07-20', 0),
('2012-07-21', 0),
('2012-07-22', 0),
('2012-07-23', 0),
('2012-07-24', 0),
('2012-07-25', 0),
('2012-07-26', 0),
('2012-07-27', 0),
('2012-07-28', 0),
('2012-07-29', 0),
('2012-07-30', 0),
('2012-07-31', 0),
('2012-08-01', 0),
('2012-08-02', 0),
('2012-08-03', 0),
('2012-08-04', 0),
('2012-08-05', 0),
('2012-08-06', 0),
('2012-08-07', 0),
('2012-08-08', 0),
('2012-08-09', 0),
('2012-08-10', 0),
('2012-08-11', 0),
('2012-08-12', 0),
('2012-08-13', 0),
('2012-08-14', 0),
('2012-08-15', 1),
('2012-08-16', 0),
('2012-08-17', 0),
('2012-08-18', 0),
('2012-08-19', 0),
('2012-08-20', 0),
('2012-08-21', 0),
('2012-08-22', 0),
('2012-08-23', 0),
('2012-08-24', 0),
('2012-08-25', 0),
('2012-08-26', 0),
('2012-08-27', 0),
('2012-08-28', 0),
('2012-08-29', 0),
('2012-08-30', 0),
('2012-08-31', 0),
('2012-09-01', 0),
('2012-09-02', 0),
('2012-09-03', 0),
('2012-09-04', 0),
('2012-09-05', 0),
('2012-09-06', 0),
('2012-09-07', 0),
('2012-09-08', 0),
('2012-09-09', 0),
('2012-09-10', 0),
('2012-09-11', 0),
('2012-09-12', 0),
('2012-09-13', 0),
('2012-09-14', 0),
('2012-09-15', 0),
('2012-09-16', 0),
('2012-09-17', 0),
('2012-09-18', 0),
('2012-09-19', 0),
('2012-09-20', 0),
('2012-09-21', 0),
('2012-09-22', 0),
('2012-09-23', 0),
('2012-09-24', 0),
('2012-09-25', 0),
('2012-09-26', 0),
('2012-09-27', 0),
('2012-09-28', 0),
('2012-09-29', 0),
('2012-09-30', 0),
('2012-10-01', 0),
('2012-10-02', 0);

-- --------------------------------------------------------

--
-- Structure de la table `fermetures`
--

CREATE TABLE IF NOT EXISTS `fermetures` (
  `TMA` varchar(50) NOT NULL,
  `DATE_FERM` date NOT NULL,
  PRIMARY KEY (`TMA`,`DATE_FERM`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Contenu de la table `fermetures`
--

INSERT INTO `fermetures` (`TMA`, `DATE_FERM`) VALUES
('IFP N2', '2012-05-18'),
('IFP N2', '2012-11-02'),
('IFP N2', '2012-12-24'),
('IFP N2', '2012-12-26'),
('IFP N2', '2012-12-27'),
('IFP N2', '2012-12-28'),
('IFP N2', '2012-12-31'),
('IFP N3', '2012-05-18'),
('IFP N3', '2012-11-02'),
('IFP N3', '2012-12-24'),
('IFP N3', '2012-12-26'),
('IFP N3', '2012-12-27'),
('IFP N3', '2012-12-28'),
('IFP N3', '2012-12-31'),
('MICHELIN QMP', '2012-04-30'),
('MICHELIN QMP', '2012-05-07'),
('MICHELIN QMP', '2012-05-18');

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
('Absences', 'absence.php', 'icon-plane icon-white', 3, 'ADMIN', 'VISITEUR', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Accueil', 'index.php', 'icon-home icon-white', 1, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Affectations', 'affectation.php', 'icon-tag icon-white', 4, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Astreintes', 'astreintes.php', 'icon-list-alt icon-white', 8, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Calendrier', 'calendrier.php', 'icon-calendar icon-white', 7, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Droits', 'droit.php', 'icon-home icon-white', 11, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Fermetures', 'fermeture.php', 'icon-lock icon-white', 6, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('MotDePasse', 'mdp.php', 'icon-home icon-white', 13, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR'),
('Pages', 'page.php', 'icon-home icon-white', 12, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('Pbastreintes', 'Pbastreintes.php', 'icon-warning-sign icon-white', 9, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Roles', 'role.php', 'icon-home icon-white', 10, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN'),
('TMAs', 'tma.php', 'icon-eye-open icon-white', 5, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR'),
('Utilisateurs', 'utilisateur.php', 'icon-user icon-white', 2, 'ADMIN', 'ADMIN', 'ADMIN', 'ADMIN', 'VISITEUR', 'VISITEUR');

-- --------------------------------------------------------

--
-- Structure de la table `roles`
--

CREATE TABLE IF NOT EXISTS `roles` (
  `ROLE` varchar(50) NOT NULL,
  `NIVEAU` int(11) NOT NULL,
  PRIMARY KEY (`ROLE`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Contenu de la table `roles`
--

INSERT INTO `roles` (`ROLE`, `NIVEAU`) VALUES
('ADMIN', 4),
('VISITEUR', 0);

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

--
-- Contenu de la table `tma`
--

INSERT INTO `tma` (`NOM`, `LOGICIEL`, `VERSION`) VALUES
('APAVE', 'Starlims', '9.415'),
('ARKEMA', 'ILAC + ARAMIS', ''),
('AXENS', 'Starlims', '10.3'),
('BUTACHIMIE', 'Winlims', '5'),
('IFP N2', 'SQL*LIMS', '5.1'),
('IFP N3', 'SQL*LIMS', '5.1'),
('LIMAGRAIN', 'Starlims', '10.4'),
('LOREAL EPISKIN', 'Labware + EWB', '5 + ?'),
('LOREAL EWB R&I', 'eWorkBook', ''),
('LOREAL LIMS', 'Labware', '5'),
('MICHELIN QMP', 'Starlims', '10.4'),
('PERNOD', 'STARLIMS', '10.1'),
('STALLERGENES', 'Starlims', '10.5');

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
-- Contenu de la table `users`
--

INSERT INTO `users` (`NOM`, `ROLE`, `MDP`) VALUES
('AM', 'VISITEUR', ''),
('BMU', 'VISITEUR', ''),
('EBT', 'VISITEUR', ''),
('ELC', 'VISITEUR', ''),
('FM', 'VISITEUR', ''),
('JBD', 'VISITEUR', ''),
('MBN', 'VISITEUR', ''),
('MGRR', 'ADMIN', '99174740d6c03f234436374398d52c6d'),
('MGRR2', 'ADMIN', '99174740d6c03f234436374398d52c6d'),
('MME', 'VISITEUR', ''),
('MTT', 'VISITEUR', ''),
('POD', 'VISITEUR', ''),
('PZ', 'VISITEUR', ''),
('RV', 'VISITEUR', ''),
('VGE', 'VISITEUR', ''),
('YC', 'VISITEUR', '99174740d6c03f234436374398d52c6d'),
('YMN', 'VISITEUR', '');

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
