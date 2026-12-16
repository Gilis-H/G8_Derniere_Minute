-- Après migrer_employes_equipes.sql uniquement. Le modèle précédent
-- doit être vide de comptes et d'affectations de personnel.
USE escape_game;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
DELIMITER //
CREATE PROCEDURE migrer_fonctions_jeu()
BEGIN
  IF EXISTS (SELECT 1 FROM Animateur) OR EXISTS (SELECT 1 FROM Mallettes)
     OR EXISTS (SELECT 1 FROM Sceance)
     OR NOT EXISTS (SELECT 1 FROM Fonction_employe WHERE id_fonction=5 AND libelle='Animateur')
     OR NOT EXISTS (SELECT 1 FROM Fonction_employe WHERE id_fonction=6 AND libelle='Agent de préparation') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Vérifier les fonctions et migrer les comptes existants manuellement.';
  END IF;

  ALTER TABLE Employe ADD UNIQUE KEY uq_employe_fonction (id_employe, id_fonction);
  CREATE TABLE Compte_jeu (
    id_employe INT UNSIGNED NOT NULL PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    actif BOOLEAN NOT NULL DEFAULT TRUE CHECK (actif IN (0,1)),
    FOREIGN KEY (id_employe) REFERENCES Employe (id_employe)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  ALTER TABLE Mallettes DROP FOREIGN KEY Mallettes_ibfk_2;
  ALTER TABLE Mallettes
    DROP COLUMN fonction,
    CHANGE id_animateur id_preparateur INT UNSIGNED NOT NULL,
    ADD id_fonction_requise INT UNSIGNED GENERATED ALWAYS AS (6) STORED,
    ADD FOREIGN KEY (id_preparateur, id_fonction_requise) REFERENCES Employe (id_employe, id_fonction);

  ALTER TABLE Sceance DROP FOREIGN KEY Sceance_ibfk_1;
  ALTER TABLE Sceance
    DROP COLUMN fonction,
    ADD id_fonction_requise INT UNSIGNED GENERATED ALWAYS AS (5) STORED,
    ADD FOREIGN KEY (id_animateur, id_fonction_requise) REFERENCES Employe (id_employe, id_fonction);

  DROP TABLE Animateur;
END//
DELIMITER ;
CALL migrer_fonctions_jeu();
DROP PROCEDURE migrer_fonctions_jeu;
