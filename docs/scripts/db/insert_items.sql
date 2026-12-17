-- Import unique sur une base fraîche initialisée par creer_base_escape_game.sql.
-- Données de enigmes_escape_game.csv et materiel_escape_game.csv.
-- Le MLD ne prévoit pas la difficulté. Aucune mallette fournie dans les CSV.
USE escape_game;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET SESSION foreign_key_checks = 1;
START TRANSACTION;

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Les nombres cachés', 'Trois chiffres cachés dans les illustrations donnent le code', '472',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Observation'));
SET @id_nombres_caches = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le message invisible', 'Une feuille blanche cache un mot à l''encre invisible', 'NORD',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Révélation'));
SET @id_message_invisible = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Calcul de symboles', 'Chaque symbole vaut un chiffre ; le résultat ouvre le cadenas', '1985',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Logique'));
SET @id_calcul_symboles = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le chiffre de César', 'Un mot chiffré avec un décalage de 3 lettres', 'CLEFS',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Décodage'));
SET @id_chiffre_cesar = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le chemin fléché', 'Suivre des directions sur un plan pour obtenir la séquence', '↑ → ↓ ↓ ←',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Orientation'));
SET @id_chemin_fleche = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('La clé cachée', 'La clé du cadenas est glissée dans la couverture d''un carnet', 'Trouver la clé',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Fouille'));
SET @id_cle_cachee = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Écriture miroir', 'Un texte écrit à l''envers se lit avec le miroir', 'Le temps est la clé',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Révélation'));
SET @id_ecriture_miroir = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le micro-texte', 'Un texte minuscule n''est lisible qu''à la loupe', 'Page 12',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Observation'));
SET @id_micro_texte = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le filtre rouge', 'Un chiffre noyé dans des hachures apparaît avec le filtre', '9',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Révélation'));
SET @id_filtre_rouge = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('La grille perforée', 'La grille posée sur une page isole un mot', 'SABLE',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Décodage'));
SET @id_grille_perforee = LAST_INSERT_ID();

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le coffre final', 'Combiner les résultats précédents pour ouvrir le coffre', 'Code final',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Méta-énigme'));
SET @id_coffre_final = LAST_INSERT_ID();

-- Les descriptions du matériel sont conservées dans commentaire.
INSERT INTO Accessoire (nom_accessoire, commentaire, id_cat_accessoire, quantite, id_enigme)
VALUES
  ('Cadenas à code 3 chiffres', 'Cadenas à combinaison numérique',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 2, @id_nombres_caches),
  ('Cadenas à code 4 chiffres', 'Cadenas à combinaison numérique',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 2, @id_calcul_symboles),
  ('Cadenas à lettres', 'Cadenas à combinaison alphabétique',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 1, @id_chiffre_cesar),
  ('Cadenas directionnel', 'S''ouvre avec une séquence de flèches',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 1, @id_chemin_fleche),
  ('Cadenas à clé', 'Cadenas classique avec clé à cacher',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 1, @id_cle_cachee),
  ('Boîte cadenassable', 'Petite boîte en bois avec moraillon',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Contenant'), 2, NULL),
  ('Coffret final', 'Coffre principal contenant la récompense',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Contenant'), 1, @id_coffre_final),
  ('Lampe UV', 'Révèle l''encre invisible',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1, @id_message_invisible),
  ('Stylo encre invisible', 'Écrit des messages visibles aux UV',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1, @id_message_invisible),
  ('Loupe', 'Lecture de micro-textes',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1, @id_micro_texte),
  ('Miroir', 'Lecture d''un texte écrit en miroir',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1, @id_ecriture_miroir),
  ('Filtre rouge', 'Calque révélant un message caché',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1, @id_filtre_rouge),
  ('Disque de César', 'Disque pour chiffrer/déchiffrer par décalage',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Décodage'), 1, @id_chiffre_cesar),
  ('Grille perforée', 'Cache à superposer sur un texte',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Décodage'), 1, @id_grille_perforee),
  ('Sablier ou minuteur', 'Matérialise le temps restant',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Gestion du jeu'), 1, @id_coffre_final);

COMMIT;
