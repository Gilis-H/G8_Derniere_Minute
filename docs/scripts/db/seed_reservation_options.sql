-- Données de référence pour le formulaire de réservation.
-- À exécuter manuellement après creer_base_escape_game.sql.
USE escape_game;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
START TRANSACTION;

INSERT INTO Scenario (nom)
SELECT options.nom
FROM (
  SELECT 'pole nord' AS nom
  UNION ALL SELECT 'espion'
  UNION ALL SELECT 'zombie'
  UNION ALL SELECT 'prison'
  UNION ALL SELECT 'braquage'
  UNION ALL SELECT 'ecole'
  UNION ALL SELECT 'ferme'
) AS options
WHERE NOT EXISTS (
  SELECT 1 FROM Scenario s WHERE s.nom = options.nom
);

INSERT INTO Creneau (heure_debut) VALUES
  ('14:00:00'),
  ('15:00:00'),
  ('16:00:00'),
  ('17:00:00'),
  ('18:00:00'),
  ('19:00:00'),
  ('20:00:00')
ON DUPLICATE KEY UPDATE heure_debut = VALUES(heure_debut);

COMMIT;
