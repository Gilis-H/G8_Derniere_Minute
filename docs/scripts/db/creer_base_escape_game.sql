-- MariaDB, Préparation des séances. Installation sur une base vide.
-- Exécuter ensuite insert_employes.sql puis insert_items.sql une seule fois.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS escape_game CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE escape_game;
SET default_storage_engine = InnoDB;
SET SESSION foreign_key_checks = 1;
SET SESSION check_constraint_checks = ON;

CREATE TABLE Departement (
  code_departement CHAR(3) PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE Fonction (
  id_fonction INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO Departement (code_departement, nom) VALUES
  ('ACC', 'Accueil'), ('ANI', 'Animation'), ('PRE', 'Préparation');

INSERT INTO Fonction (libelle) VALUES
  ('Responsable'), ('Membre du service'), ('Référent de permanence'),
  ('Agent d’accueil'), ('Animateur'), ('Agent de préparation');

-- Le SSO identifie le compte AD. Les relations internes utilisent id_employe.
CREATE TABLE Employe (
  id_employe INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code_departement CHAR(3) NOT NULL,
  id_fonction INT UNSIGNED NOT NULL,
  nom VARCHAR(255) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  id_ad VARCHAR(100) NOT NULL UNIQUE CHECK (CHAR_LENGTH(TRIM(id_ad)) > 0),
  FOREIGN KEY (code_departement) REFERENCES Departement (code_departement),
  FOREIGN KEY (id_fonction) REFERENCES Fonction (id_fonction)
);

CREATE TABLE Agent_accueil (
  id_employe INT UNSIGNED PRIMARY KEY,
  FOREIGN KEY (id_employe) REFERENCES Employe (id_employe)
);

CREATE TABLE Responsable (
  id_employe INT UNSIGNED PRIMARY KEY,
  FOREIGN KEY (id_employe) REFERENCES Employe (id_employe)
);

CREATE TABLE Preparateur (
  id_employe INT UNSIGNED PRIMARY KEY,
  FOREIGN KEY (id_employe) REFERENCES Employe (id_employe)
);

CREATE TABLE Client (
  id_client INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(255) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL UNIQUE,
  mdp VARCHAR(255) NOT NULL COMMENT 'Hachage uniquement'
);

CREATE TABLE Equipe (
  id_equipe INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_client INT UNSIGNED NOT NULL UNIQUE,
  nom_equipe VARCHAR(100) NOT NULL,
  UNIQUE (id_equipe, id_client),
  FOREIGN KEY (id_client) REFERENCES Client (id_client)
);

CREATE TABLE Creneau (
  id_creneau INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  heure_debut TIME NOT NULL UNIQUE
);

CREATE TABLE Scenario (
  id_scenario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(255) NOT NULL
);

CREATE TABLE Statut (
  id_statut INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO Statut (nom) VALUES
  ('en_attente'), ('validee'), ('refusee'), ('annulee'), ('terminee');

CREATE TABLE Reservation (
  id_reservation INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_agent_accueil INT UNSIGNED NULL,
  id_creneau INT UNSIGNED NOT NULL,
  id_equipe INT UNSIGNED NOT NULL,
  id_client INT UNSIGNED NOT NULL,
  id_statut INT UNSIGNED NOT NULL,
  id_scenario INT UNSIGNED NOT NULL,
  date_reservation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_jeu DATE NOT NULL,
  nb_participants INT UNSIGNED NOT NULL CHECK (nb_participants > 0),
  FOREIGN KEY (id_agent_accueil) REFERENCES Agent_accueil (id_employe),
  FOREIGN KEY (id_creneau) REFERENCES Creneau (id_creneau),
  FOREIGN KEY (id_client) REFERENCES Client (id_client),
  FOREIGN KEY (id_equipe, id_client) REFERENCES Equipe (id_equipe, id_client),
  FOREIGN KEY (id_statut) REFERENCES Statut (id_statut),
  FOREIGN KEY (id_scenario) REFERENCES Scenario (id_scenario)
);

CREATE TABLE Mallette (
  id_mallette INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_scenario INT UNSIGNED NOT NULL,
  FOREIGN KEY (id_scenario) REFERENCES Scenario (id_scenario),
  id_preparateur INT UNSIGNED NOT NULL,
  FOREIGN KEY (id_preparateur) REFERENCES Preparateur (id_employe)
);

CREATE TABLE Seance (
  id_seance INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_responsable INT UNSIGNED NOT NULL,
  id_mallette INT UNSIGNED NULL,
  id_reservation INT UNSIGNED NOT NULL UNIQUE,
  FOREIGN KEY (id_responsable) REFERENCES Responsable (id_employe),
  FOREIGN KEY (id_mallette) REFERENCES Mallette (id_mallette),
  FOREIGN KEY (id_reservation) REFERENCES Reservation (id_reservation)
);

CREATE TABLE type_enigme (
  id_type_enigme INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO type_enigme (nom) VALUES
  ('Observation'), ('Révélation'), ('Logique'), ('Décodage'),
  ('Orientation'), ('Fouille'), ('Méta-énigme');

CREATE TABLE categorie_accessoire (
  id_cat_accessoire INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE
);

INSERT INTO categorie_accessoire (nom) VALUES
  ('Verrouillage'), ('Contenant'), ('Révélation'), ('Décodage'), ('Gestion du jeu');

-- Le matériel en stock peut être importé avant la préparation des mallettes.
CREATE TABLE Enigme (
  id_enigme INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_mallette INT UNSIGNED NULL,
  id_type_enigme INT UNSIGNED NOT NULL,
  nom_enigme VARCHAR(255) NOT NULL,
  consigne TEXT NOT NULL,
  solution TEXT NOT NULL,
  FOREIGN KEY (id_mallette) REFERENCES Mallette (id_mallette),
  FOREIGN KEY (id_type_enigme) REFERENCES type_enigme (id_type_enigme)
);

CREATE TABLE Accessoire (
  id_accessoire INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_mallette INT UNSIGNED NULL,
  id_cat_accessoire INT UNSIGNED NOT NULL,
  id_enigme INT UNSIGNED NULL,
  nom_accessoire VARCHAR(255) NOT NULL,
  operationnel BOOLEAN NOT NULL DEFAULT FALSE CHECK (operationnel IN (0,1)),
  commentaire TEXT,
  quantite INT UNSIGNED NOT NULL DEFAULT 1,
  FOREIGN KEY (id_mallette) REFERENCES Mallette (id_mallette),
  FOREIGN KEY (id_enigme) REFERENCES Enigme (id_enigme),
  FOREIGN KEY (id_cat_accessoire) REFERENCES categorie_accessoire (id_cat_accessoire)
);

-- Fournir l'identifiant du créneau et le nombre de participants.
DELIMITER //
CREATE PROCEDURE reserver_creneau(
  IN p_client INT UNSIGNED, IN p_equipe INT UNSIGNED, IN p_nom_equipe VARCHAR(100),
  IN p_scenario INT UNSIGNED, IN p_date DATE, IN p_creneau INT UNSIGNED,
  IN p_participants INT UNSIGNED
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
  INSERT INTO Reservation (id_client, id_equipe, id_scenario, date_jeu,
                           id_creneau, nb_participants, id_statut)
  VALUES (p_client, v_equipe, p_scenario, p_date, p_creneau, p_participants,
          (SELECT id_statut FROM Statut WHERE nom = 'en_attente'));
  COMMIT;
  SELECT LAST_INSERT_ID() AS id_reservation, v_equipe AS id_equipe;
END//
DELIMITER ;
