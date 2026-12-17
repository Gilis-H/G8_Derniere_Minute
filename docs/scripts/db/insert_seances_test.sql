-- MariaDB / phpMyAdmin. Après creer_base_escape_game.sql et insert_employes.sql.
-- Une seule série de tests. Une réimportation conserve les dates et les affectations.
USE escape_game;
SET NAMES utf8mb4;

DELIMITER //
BEGIN NOT ATOMIC
    DECLARE agent, resp1, resp2, statut_valide INT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SELECT MIN(id_employe) INTO agent FROM Agent_accueil;
    SELECT MIN(id_employe), MAX(id_employe) INTO resp1, resp2 FROM Responsable;
    SELECT MIN(id_statut) INTO statut_valide FROM Statut WHERE nom = 'validee';
    IF agent IS NULL OR resp1 IS NULL OR resp1 = resp2 OR statut_valide IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Il faut un agent, deux responsables et le statut validee.';
    END IF;

    CREATE TEMPORARY TABLE dm_planning_test (
        email VARCHAR(150) PRIMARY KEY, nom VARCHAR(50), prenom VARCHAR(50),
        equipe VARCHAR(60), theme VARCHAR(80), jour DATE, heure TIME, joueurs INT, responsable INT
    ) ENGINE=InnoDB;
    INSERT INTO dm_planning_test VALUES
        ('dm01@example.invalid','Martin','Lina','Les Lynx','Le laboratoire',CURDATE()+INTERVAL 1 DAY,'14:00',4,resp1),
        ('dm02@example.invalid','Simon','Tom','Les Hiboux','Le bunker',CURDATE()+INTERVAL 1 DAY,'14:00',5,resp2),
        ('dm03@example.invalid','Leclerc','Inès','Les Renards','Le laboratoire',CURDATE()+INTERVAL 1 DAY,'16:00',3,resp1),
        ('dm04@example.invalid','Dubois','Noé','Les Loups','Le bunker',CURDATE()+INTERVAL 2 DAY,'14:00',6,resp2);

    -- Ne jamais rattacher une équipe de test à un compte déjà présent.
    DELETE p FROM dm_planning_test p JOIN Client c ON c.email = p.email;
    INSERT INTO Creneau (heure_debut)
        SELECT DISTINCT p.heure FROM dm_planning_test p
        WHERE NOT EXISTS (SELECT 1 FROM Creneau c WHERE c.heure_debut = p.heure);
    INSERT INTO Scenario (nom)
        SELECT DISTINCT p.theme FROM dm_planning_test p
        WHERE NOT EXISTS (SELECT 1 FROM Scenario s WHERE s.nom = p.theme);
    -- Comptes fictifs sans connexion possible (aucun mot de passe utilisable).
    INSERT INTO Client (nom, prenom, email, mdp)
        SELECT nom, prenom, email, '!' FROM dm_planning_test;
    INSERT INTO Equipe (id_client, nom_equipe)
        SELECT c.id_client, p.equipe FROM dm_planning_test p JOIN Client c USING (email);
    INSERT INTO Reservation (id_agent_accueil, id_creneau, id_equipe, id_client,
                             id_statut, id_scenario, date_jeu, nb_participants)
        SELECT agent, h.id_creneau, e.id_equipe, c.id_client, statut_valide,
               (SELECT MIN(id_scenario) FROM Scenario WHERE nom = p.theme), p.jour, p.joueurs
        FROM dm_planning_test p JOIN Client c USING (email)
        JOIN Equipe e USING (id_client) JOIN Creneau h ON h.heure_debut = p.heure;
    INSERT INTO Seance (id_responsable, id_reservation, id_mallette)
        SELECT p.responsable, r.id_reservation, NULL
        FROM dm_planning_test p JOIN Client c USING (email) JOIN Reservation r USING (id_client);
    DROP TEMPORARY TABLE dm_planning_test;
    COMMIT;
END//
DELIMITER ;

SELECT s.id_seance, r.date_jeu, h.heure_debut, e.nom_equipe, sc.nom AS scenario, r.nb_participants, s.id_mallette
FROM Seance s JOIN Reservation r USING (id_reservation) JOIN Equipe e USING (id_equipe)
JOIN Client c ON c.id_client = r.id_client JOIN Creneau h USING (id_creneau)
JOIN Scenario sc USING (id_scenario)
WHERE c.email IN ('dm01@example.invalid','dm02@example.invalid','dm03@example.invalid','dm04@example.invalid')
ORDER BY r.date_jeu, h.heure_debut, s.id_seance;
