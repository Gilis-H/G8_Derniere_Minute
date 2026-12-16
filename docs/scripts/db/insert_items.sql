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

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le message invisible', 'Une feuille blanche cache un mot à l''encre invisible', 'NORD',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Révélation'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Calcul de symboles', 'Chaque symbole vaut un chiffre ; le résultat ouvre le cadenas', '1985',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Logique'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le chiffre de César', 'Un mot chiffré avec un décalage de 3 lettres', 'CLEFS',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Décodage'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le chemin fléché', 'Suivre des directions sur un plan pour obtenir la séquence', '↑ → ↓ ↓ ←',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Orientation'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('La clé cachée', 'La clé du cadenas est glissée dans la couverture d''un carnet', 'Trouver la clé',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Fouille'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Écriture miroir', 'Un texte écrit à l''envers se lit avec le miroir', 'Le temps est la clé',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Révélation'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le micro-texte', 'Un texte minuscule n''est lisible qu''à la loupe', 'Page 12',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Observation'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le filtre rouge', 'Un chiffre noyé dans des hachures apparaît avec le filtre', '9',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Révélation'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('La grille perforée', 'La grille posée sur une page isole un mot', 'SABLE',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Décodage'));

INSERT INTO Enigme (nom_enigme, consigne, solution, id_type_enigme)
VALUES ('Le coffre final', 'Combiner les résultats précédents pour ouvrir le coffre', 'Code final',
        (SELECT id_type_enigme FROM type_enigme WHERE nom = 'Méta-énigme'));

-- Les descriptions du matériel sont conservées dans commentaire.
INSERT INTO Accessoire (nom_accessoire, commentaire, id_cat_accessoire, quantite)
VALUES
  ('Cadenas à code 3 chiffres', 'Cadenas à combinaison numérique',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 2),
  ('Cadenas à code 4 chiffres', 'Cadenas à combinaison numérique',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 2),
  ('Cadenas à lettres', 'Cadenas à combinaison alphabétique',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 1),
  ('Cadenas directionnel', 'S''ouvre avec une séquence de flèches',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 1),
  ('Cadenas à clé', 'Cadenas classique avec clé à cacher',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Verrouillage'), 1),
  ('Boîte cadenassable', 'Petite boîte en bois avec moraillon',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Contenant'), 2),
  ('Coffret final', 'Coffre principal contenant la récompense',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Contenant'), 1),
  ('Lampe UV', 'Révèle l''encre invisible',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1),
  ('Stylo encre invisible', 'Écrit des messages visibles aux UV',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1),
  ('Loupe', 'Lecture de micro-textes',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1),
  ('Miroir', 'Lecture d''un texte écrit en miroir',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1),
  ('Filtre rouge', 'Calque révélant un message caché',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Révélation'), 1),
  ('Disque de César', 'Disque pour chiffrer/déchiffrer par décalage',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Décodage'), 1),
  ('Grille perforée', 'Cache à superposer sur un texte',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Décodage'), 1),
  ('Sablier ou minuteur', 'Matérialise le temps restant',
   (SELECT id_cat_accessoire FROM categorie_accessoire WHERE nom = 'Gestion du jeu'), 1);

COMMIT;
