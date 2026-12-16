-- Installation sur une base vide. Ce script ne migre pas un ancien schéma.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS `escape_game`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `escape_game`;

CREATE TABLE `Scénario` (
  `id_scenario` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id_scenario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les fonctions internes ne donnent aucun droit de jeu automatiquement.
CREATE TABLE Departement (
  code_departement CHAR(3) NOT NULL PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Fonction_employe (
  id_fonction INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Employe (
  id_employe INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  matricule VARCHAR(20) NOT NULL UNIQUE,
  prenom VARCHAR(100) NOT NULL,
  nom VARCHAR(255) NOT NULL,
  identifiant_suggere VARCHAR(100) NOT NULL,
  code_departement CHAR(3) NOT NULL,
  id_fonction INT UNSIGNED NOT NULL,
  FOREIGN KEY (code_departement) REFERENCES Departement (code_departement),
  FOREIGN KEY (id_fonction) REFERENCES Fonction_employe (id_fonction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO Departement (code_departement, nom) VALUES
  ('ACC', 'Accueil'), ('ANI', 'Animation'), ('PRE', 'Préparation');

INSERT INTO Fonction_employe (libelle) VALUES
  ('Responsable'), ('Membre du service'), ('Référent de permanence'),
  ('Agent d’accueil'), ('Animateur'), ('Agent de préparation');

-- Un rôle obligatoire et exclusif. Les clés composites imposent le rôle
-- attendu même en cas de modification ultérieure d'un animateur.
CREATE TABLE Animateur (
  id_animateur INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_employe INT UNSIGNED NOT NULL UNIQUE,
  FOREIGN KEY (id_employe) REFERENCES Employe (id_employe),
  email VARCHAR(254) NOT NULL UNIQUE,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE CHECK (actif IN (0,1)),
  fonction VARCHAR(20) NOT NULL CHECK (fonction IN ('preparateur','responsable')),
  UNIQUE KEY uq_animateur_fonction (id_animateur, fonction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Mallettes (
  id_Mallettes INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_scenario INT UNSIGNED NOT NULL,
  id_animateur INT UNSIGNED NOT NULL,
  fonction VARCHAR(20) GENERATED ALWAYS AS ('preparateur') STORED,
  UNIQUE KEY uq_mallette_scenario (id_Mallettes, id_scenario),
  FOREIGN KEY (id_scenario) REFERENCES `Scénario` (id_scenario),
  FOREIGN KEY (id_animateur, fonction) REFERENCES Animateur (id_animateur, fonction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id_cat` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_cat`),
  UNIQUE KEY `uq_categories_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`nom`) VALUES
  ('Verrouillage'),
  ('Contenant'),
  ('Révélation'),
  ('Décodage'),
  ('Gestion du jeu')
ON DUPLICATE KEY UPDATE `nom` = VALUES(`nom`);

CREATE TABLE `type_enigme` (
  `id_type_enigme` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id_type_enigme`),
  UNIQUE KEY `uq_type_enigme_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `type_enigme` (`nom`) VALUES
  ('Observation'),
  ('Révélation'),
  ('Logique'),
  ('Décodage'),
  ('Orientation'),
  ('Fouille'),
  ('Méta-énigme')
ON DUPLICATE KEY UPDATE `nom` = VALUES(`nom`);

CREATE TABLE `Enigmes` (
  `id_Enigme` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom_enigme` VARCHAR(255) NOT NULL,
  `consigne` TEXT NOT NULL COMMENT 'Description qui guide les joueurs vers la solution',
  `solution` TEXT NOT NULL,
  `id_Mallettes` INT UNSIGNED NULL,
  `id_type_enigme` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id_Enigme`),
  KEY `idx_enigmes_mallettes` (`id_Mallettes`),
  KEY `idx_enigmes_type` (`id_type_enigme`),
  CONSTRAINT `fk_enigmes_mallettes`
    FOREIGN KEY (`id_Mallettes`) REFERENCES `Mallettes` (`id_Mallettes`)
    ON DELETE RESTRICT,
  CONSTRAINT `fk_enigmes_type_enigme`
    FOREIGN KEY (`id_type_enigme`) REFERENCES `type_enigme` (`id_type_enigme`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Accessoires` (
  `id_Accessoire` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom_accessoire` VARCHAR(255) NOT NULL,
  `operationnel` BOOLEAN NOT NULL DEFAULT FALSE CHECK (operationnel IN (0,1)),
  `commentaire` TEXT NULL,
  `id_Mallettes` INT UNSIGNED NULL,
  `id_cat` INT UNSIGNED NOT NULL,
  `quantite` INT UNSIGNED NOT NULL DEFAULT 1 CHECK (quantite > 0),
  `id_Enigme` INT UNSIGNED NULL,
  PRIMARY KEY (`id_Accessoire`),
  KEY `idx_accessoires_mallettes` (`id_Mallettes`),
  KEY `idx_accessoires_categorie` (`id_cat`),
  KEY `idx_accessoires_enigme` (`id_Enigme`),
  CONSTRAINT `fk_accessoires_mallettes`
    FOREIGN KEY (`id_Mallettes`) REFERENCES `Mallettes` (`id_Mallettes`)
    ON DELETE RESTRICT,
  CONSTRAINT `fk_accessoires_categories`
    FOREIGN KEY (`id_cat`) REFERENCES `categories` (`id_cat`),
  CONSTRAINT `fk_accessoires_enigmes`
    FOREIGN KEY (`id_Enigme`) REFERENCES `Enigmes` (`id_Enigme`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Client (
  id_client INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(255) NOT NULL,
  prenom VARCHAR(255) NOT NULL,
  email VARCHAR(254) NOT NULL UNIQUE,
  mot_de_passe_hash VARCHAR(255) NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE CHECK (actif IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Equipe (
  id_equipe INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nom_equipe VARCHAR(100) NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_equipe_client (id_equipe, id_client),
  FOREIGN KEY (id_client) REFERENCES Client (id_client)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une affectation commence à la remise effective de la mallette.
-- La clé unique autorise plusieurs affectations clôturées (NULL).
CREATE TABLE Affectation (
  id_affectation INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_equipe INT UNSIGNED NOT NULL,
  id_Mallettes INT UNSIGNED NOT NULL,
  id_scenario INT UNSIGNED NOT NULL,
  date_debut DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  date_fin DATETIME(6) NULL,
  mallette_en_cours INT UNSIGNED GENERATED ALWAYS AS
    (IF(date_fin IS NULL, id_Mallettes, NULL)) STORED,
  UNIQUE KEY uq_mallette_en_cours (mallette_en_cours),
  UNIQUE KEY uq_affectation_equipe (id_affectation, id_equipe, id_scenario),
  FOREIGN KEY (id_equipe) REFERENCES Equipe (id_equipe),
  FOREIGN KEY (id_Mallettes, id_scenario) REFERENCES Mallettes (id_Mallettes, id_scenario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réservation possible avant attribution du matériel pour le client référent.
-- Les coordonnées conservent le contact au moment de la réservation.
CREATE TABLE Reservations (
  id_reservation INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(255) NOT NULL,
  `prénom` VARCHAR(255) NOT NULL,
  email VARCHAR(254) NOT NULL,
  date_time DATETIME NOT NULL,
  creneau VARCHAR(100) NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  id_equipe INT UNSIGNED NOT NULL,
  id_scenario INT UNSIGNED NOT NULL,
  statut ENUM('en_cours','terminee','annulee') NOT NULL DEFAULT 'en_cours',
  client_en_cours INT UNSIGNED GENERATED ALWAYS AS
    (IF(statut = 'en_cours', id_client, NULL)) STORED,
  UNIQUE KEY uq_client_en_cours (client_en_cours),
  UNIQUE KEY uq_reservation_equipe (id_reservation, id_equipe, id_scenario),
  FOREIGN KEY (id_equipe, id_client) REFERENCES Equipe (id_equipe, id_client),
  FOREIGN KEY (id_scenario) REFERENCES `Scénario` (id_scenario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les deux clés composites interdisent de mélanger équipes ou scénarios.
CREATE TABLE Sceance (
  id_sceance INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_reservation INT UNSIGNED NOT NULL UNIQUE,
  id_animateur INT UNSIGNED NOT NULL,
  fonction VARCHAR(20) GENERATED ALWAYS AS ('responsable') STORED,
  id_affectation INT UNSIGNED NOT NULL,
  id_equipe INT UNSIGNED NOT NULL,
  id_scenario INT UNSIGNED NOT NULL,
  FOREIGN KEY (id_animateur, fonction) REFERENCES Animateur (id_animateur, fonction),
  FOREIGN KEY (id_reservation, id_equipe, id_scenario)
    REFERENCES Reservations (id_reservation, id_equipe, id_scenario),
  FOREIGN KEY (id_affectation, id_equipe, id_scenario)
    REFERENCES Affectation (id_affectation, id_equipe, id_scenario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER //
CREATE TRIGGER verifier_remise BEFORE INSERT ON Affectation
FOR EACH ROW
BEGIN
  SET NEW.date_debut = CURRENT_TIMESTAMP(6);
  IF NEW.date_fin IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Une remise doit être ouverte.';
  END IF;

  -- Les accessoires peuvent être importés avant le rangement dans la mallette.
  -- Un accessoire requis mais absent empêche la remise.
  IF NOT EXISTS (SELECT 1 FROM Accessoires WHERE id_Mallettes = NEW.id_Mallettes)
     OR EXISTS (
       SELECT 1 FROM Accessoires a LEFT JOIN Enigmes e ON e.id_Enigme = a.id_Enigme
       WHERE (a.id_Mallettes = NEW.id_Mallettes AND
              (a.operationnel <> TRUE OR
               (a.id_Enigme IS NOT NULL AND NOT (e.id_Mallettes <=> NEW.id_Mallettes))))
          OR (e.id_Mallettes = NEW.id_Mallettes AND NOT (a.id_Mallettes <=> NEW.id_Mallettes))
     ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accessoires absents, mal rangés ou non opérationnels.';
  END IF;
END//

-- Clôturer avec UPDATE Affectation SET date_fin = NOW(6) WHERE id_affectation = ...
CREATE TRIGGER cloturer_affectation BEFORE UPDATE ON Affectation
FOR EACH ROW
BEGIN
  IF OLD.date_fin IS NOT NULL OR NEW.date_fin IS NULL
     OR OLD.id_affectation <> NEW.id_affectation OR OLD.id_equipe <> NEW.id_equipe
     OR OLD.id_Mallettes <> NEW.id_Mallettes OR OLD.id_scenario <> NEW.id_scenario
     OR OLD.date_debut <> NEW.date_debut THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seule la clôture de la remise est permise.';
  END IF;
  SET NEW.date_fin = CURRENT_TIMESTAMP(6);
END//

CREATE TRIGGER conserver_affectation BEFORE DELETE ON Affectation
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Clôturer la remise pour conserver son historique.';
END//
CREATE TRIGGER verifier_seance BEFORE INSERT ON Sceance
FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM Affectation WHERE id_affectation = NEW.id_affectation
             AND date_fin IS NOT NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette affectation est clôturée.';
  END IF;
END//

CREATE TRIGGER verifier_changement_seance BEFORE UPDATE ON Sceance
FOR EACH ROW
BEGIN
  IF NEW.id_affectation <> OLD.id_affectation OR NEW.id_reservation <> OLD.id_reservation THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La réservation et la remise de la séance sont fixes.';
  END IF;
END//
DELIMITER ;


-- Appel autonome. Passer NULL pour créer l'équipe lors de la première
-- réservation, puis son identifiant pour réutiliser cette équipe.
-- Exemple : CALL reserver_creneau(1, NULL, 'Alpha', 1, '2027-01-03 14:00:00', '14h');
-- Passer statut à 'terminee' ou 'annulee' pour libérer le client.
DELIMITER //
CREATE PROCEDURE reserver_creneau(
  IN p_client INT UNSIGNED, IN p_equipe INT UNSIGNED, IN p_nom_equipe VARCHAR(100),
  IN p_scenario INT UNSIGNED, IN p_date DATETIME, IN p_creneau VARCHAR(100)
)
BEGIN
  DECLARE v_equipe INT UNSIGNED;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  START TRANSACTION;
  SET v_equipe = p_equipe;
  IF v_equipe IS NULL THEN
    INSERT INTO Equipe (nom_equipe, id_client) VALUES (p_nom_equipe, p_client);
    SET v_equipe = LAST_INSERT_ID();
  END IF;
  INSERT INTO Reservations (nom, `prénom`, email, date_time, creneau, id_client, id_equipe, id_scenario)
    SELECT nom, prenom, email, p_date, p_creneau, id_client, v_equipe, p_scenario
    FROM Client WHERE id_client = p_client AND actif = TRUE;
  IF ROW_COUNT() <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Client absent ou inactif.';
  END IF;
  COMMIT;
  SELECT LAST_INSERT_ID() AS id_reservation, v_equipe AS id_equipe;
END//
DELIMITER ;
