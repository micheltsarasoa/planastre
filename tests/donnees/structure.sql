-- Structure des tables du site de test au 18/12/2026, sans aucune donnée.
SET foreign_key_checks = 0;
CREATE TABLE `absences` (
  `NOM` varchar(50) NOT NULL,
  `DATE_ABS` date NOT NULL,
  `TYPE_ABS` text DEFAULT NULL,
  `VALID_ABS` int(11) NOT NULL DEFAULT 0,
  `SAISI_PAR` varchar(50) DEFAULT NULL,
  `MATIN` tinyint(1) NOT NULL,
  `APRES_MIDI` tinyint(1) NOT NULL,
  `COMMENTAIRE` varchar(50) DEFAULT '',
  PRIMARY KEY (`NOM`,`DATE_ABS`),
  KEY `DATE_ABS` (`DATE_ABS`),
  CONSTRAINT `absences_ibfk_1` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `affectations` (
  `NOM` varchar(50) NOT NULL,
  `TMA` varchar(50) NOT NULL,
  `NIVEAU` int(11) NOT NULL,
  PRIMARY KEY (`NOM`,`TMA`),
  KEY `TMA` (`TMA`),
  CONSTRAINT `affectations_ibfk_3` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`) ON UPDATE CASCADE,
  CONSTRAINT `affectations_ibfk_4` FOREIGN KEY (`TMA`) REFERENCES `tma` (`TMA`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `attributions` (
  `NOM` varchar(50) NOT NULL,
  `TMA` varchar(50) NOT NULL,
  `JOUR` date NOT NULL,
  `DEMIJOUR` varchar(2) NOT NULL,
  `COMMENTAIRE` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`NOM`,`TMA`,`JOUR`,`DEMIJOUR`),
  KEY `fk_attrib_tma` (`TMA`),
  CONSTRAINT `fk_attrib_tma` FOREIGN KEY (`TMA`) REFERENCES `tma` (`TMA`) ON UPDATE CASCADE,
  CONSTRAINT `fk_attrib_usr` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `calendrier` (
  `JOUR` date NOT NULL,
  `FERIE` int(11) NOT NULL,
  PRIMARY KEY (`JOUR`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `fermetures` (
  `TMA` varchar(50) NOT NULL,
  `DATE_FERM` date NOT NULL,
  PRIMARY KEY (`TMA`,`DATE_FERM`),
  CONSTRAINT `fermetures_ibfk_1` FOREIGN KEY (`TMA`) REFERENCES `tma` (`TMA`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `pages` (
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
  `TOUS` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`PAGE`),
  UNIQUE KEY `URL` (`URL`),
  KEY `SUPPRIMER` (`SUPPRIMER`),
  KEY `AJOUTER` (`AJOUTER`),
  KEY `MODIFIER` (`MODIFIER`),
  KEY `FILTRER` (`FILTRER`),
  KEY `SELECTIONNER` (`SELECTIONNER`),
  KEY `VISIBLE` (`VISIBLE`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `responsables` (
  `NOM` varchar(50) NOT NULL,
  `TMA` varchar(50) NOT NULL,
  KEY `fk_responsables_nom` (`NOM`),
  KEY `fk_responsables_tma` (`TMA`),
  CONSTRAINT `fk_responsables_nom` FOREIGN KEY (`NOM`) REFERENCES `users` (`NOM`) ON UPDATE CASCADE,
  CONSTRAINT `fk_responsables_tma` FOREIGN KEY (`TMA`) REFERENCES `tma` (`TMA`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `roles` (
  `ROLE` varchar(50) NOT NULL,
  `NIVEAU` int(11) NOT NULL,
  PRIMARY KEY (`ROLE`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `tma` (
  `TMA` varchar(50) NOT NULL,
  `LOGICIEL` varchar(50) NOT NULL,
  `VERSION` varchar(50) NOT NULL,
  PRIMARY KEY (`TMA`,`LOGICIEL`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
CREATE TABLE `users` (
  `NOM` varchar(50) NOT NULL,
  `ROLE` varchar(50) NOT NULL DEFAULT '0',
  `MDP` varchar(100) NOT NULL,
  PRIMARY KEY (`NOM`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
SET foreign_key_checks = 1;
