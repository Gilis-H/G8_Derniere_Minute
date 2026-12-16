-- Import unique de docs/csv/employes.csv. id_ad reprend identifiant_suggere sans transformation.
USE escape_game;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

SET SESSION foreign_key_checks = 1;
START TRANSACTION;
INSERT INTO Employe (prenom, nom, code_departement, id_ad, id_fonction)
VALUES
  ('Noé', 'Meunier', 'ACC', 'nmeunier',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Responsable')),
  ('Lya', 'Willems', 'ACC', 'lwillems',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Bastien', 'Bailly', 'ACC', 'bbailly',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Éva', 'Roy', 'ACC', 'eroy',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Référent de permanence')),
  ('Idris', 'Petit', 'ACC', 'ipetit',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Célia', 'Bertrand', 'ACC', 'cbertrand',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Romy', 'Dumont', 'ANI', 'rdumont',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Responsable')),
  ('Eliott', 'Carlier', 'ANI', 'ecarlier',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Axel', 'Dubois', 'ANI', 'adubois',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Lila', 'Lefèvre', 'ANI', 'llefevre',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Référent de permanence')),
  ('Jonas', 'Moreau', 'ANI', 'jmoreau',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Alma', 'Vandenberg', 'ANI', 'avandenberg',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Diane', 'Jadin', 'ANI', 'djadin',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Référent de permanence')),
  ('Yanis', 'Lambert', 'ANI', 'ylambert',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Nora', 'Noiret', 'PRE', 'nnoiret',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Responsable')),
  ('Ilyes', 'Collet', 'PRE', 'icollet',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Ambre', 'Brunet', 'PRE', 'abrunet',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Malo', 'Masson', 'PRE', 'mmasson',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Référent de permanence')),
  ('Nina', 'Legrand', 'PRE', 'nlegrand',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Membre du service')),
  ('Clémence', 'Bouvier', 'ACC', 'cbouvier',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent d’accueil')),
  ('Ugo', 'Evrard', 'ANI', 'uevrard',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Animateur')),
  ('Orianne', 'Henrion', 'PRE', 'ohenrion',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent de préparation')),
  ('Dario', 'Kerckhof', 'ACC', 'dkerckhof',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent d’accueil')),
  ('Myriam', 'Noël', 'ANI', 'mnoel',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Animateur')),
  ('Victor', 'Quinet', 'PRE', 'vquinet',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent de préparation')),
  ('Cleo', 'Tournay', 'ACC', 'ctournay',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent d’accueil')),
  ('Éloïse', 'Wauters', 'ANI', 'ewauters',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Animateur')),
  ('Yassine', 'Zune', 'PRE', 'yzune',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent de préparation')),
  ('Rania', 'Castel', 'ACC', 'rcastel',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent d’accueil')),
  ('Lucas', 'Flament', 'ANI', 'lflament',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Animateur')),
  ('Nora', 'Artois', 'PRE', 'nartois',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent de préparation')),
  ('Émilien', 'Deleval', 'ACC', 'edeleval',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent d’accueil')),
  ('Alma', 'George', 'ANI', 'ageorge',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Animateur')),
  ('Isaac', 'Jouret', 'PRE', 'ijouret',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent de préparation')),
  ('Maud', 'Mathot', 'ACC', 'mmathot',
   (SELECT id_fonction FROM Fonction WHERE libelle = 'Agent d’accueil'));

-- Le responsable de séance est un animateur, distinct du responsable de service.
INSERT INTO Agent_accueil (id_employe)
SELECT id_employe FROM Employe JOIN Fonction USING (id_fonction)
WHERE libelle = 'Agent d’accueil';

INSERT INTO Responsable (id_employe)
SELECT id_employe FROM Employe JOIN Fonction USING (id_fonction)
WHERE libelle = 'Animateur';

INSERT INTO Preparateur (id_employe)
SELECT id_employe FROM Employe JOIN Fonction USING (id_fonction)
WHERE libelle = 'Agent de préparation';

COMMIT;
