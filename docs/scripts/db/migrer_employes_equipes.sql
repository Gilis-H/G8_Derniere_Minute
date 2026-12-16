-- Mise à jour unique de la version précédente, sans recréer la base.
-- Les noms des animateurs viennent désormais d'Employe. Si des personnes
-- ou équipes existent, faire d'abord la correspondance avec le CSV et les clients.
USE escape_game;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DELIMITER //
CREATE PROCEDURE migrer_employes_equipes()
BEGIN
  IF EXISTS (SELECT 1 FROM Animateur) OR EXISTS (SELECT 1 FROM Equipe)
     OR EXISTS (SELECT 1 FROM Reservations) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Migration interrompue : correspondances manuelles nécessaires.';
  END IF;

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

  ALTER TABLE Animateur
    ADD id_employe INT UNSIGNED NOT NULL UNIQUE,
    ADD FOREIGN KEY (id_employe) REFERENCES Employe (id_employe),
    DROP COLUMN nom_animateur, DROP COLUMN prenom;

  ALTER TABLE Equipe
    ADD id_client INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY uq_equipe_client (id_equipe, id_client),
    ADD FOREIGN KEY (id_client) REFERENCES Client (id_client);

  -- Noms générés par le précédent script de création.
  ALTER TABLE Reservations
    DROP FOREIGN KEY Reservations_ibfk_1,
    DROP FOREIGN KEY Reservations_ibfk_2;
  ALTER TABLE Reservations
    MODIFY id_client INT UNSIGNED NOT NULL,
    ADD statut ENUM('en_cours','terminee','annulee') NOT NULL DEFAULT 'en_cours',
    ADD client_en_cours INT UNSIGNED GENERATED ALWAYS AS
    (IF(statut = 'en_cours', id_client, NULL)) STORED,
    ADD UNIQUE KEY uq_client_en_cours (client_en_cours),
    ADD FOREIGN KEY (id_equipe, id_client) REFERENCES Equipe (id_equipe, id_client);
END//
DELIMITER ;
CALL migrer_employes_equipes();
DROP PROCEDURE migrer_employes_equipes;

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
