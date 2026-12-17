<?php
declare(strict_types=1);

// Base éphémère locale. Seules les données modifiables survivent en session.
final class PreparationDemo
{
    private const TABLES = ['Mallette', 'Seance', 'Enigme', 'Accessoire'];

    public static function ouvrir(): PDO
    {
        $bd = new PDO('sqlite::memory:');
        $bd->exec(<<<'SQL'
            CREATE TABLE Employe(id_employe INTEGER, id_ad TEXT);
            INSERT INTO Employe VALUES (1,'demo'),(2,'animation');
            CREATE TABLE Preparateur(id_employe INTEGER);
            INSERT INTO Preparateur VALUES (1);
            CREATE TABLE Responsable(id_employe INTEGER);
            INSERT INTO Responsable VALUES (2);
            CREATE TABLE Scenario(id_scenario INTEGER, nom TEXT);
            INSERT INTO Scenario VALUES (1,'Espion'),(2,'Braquage');
            CREATE TABLE Equipe(id_equipe INTEGER, nom_equipe TEXT);
            INSERT INTO Equipe VALUES (1,'Les Lynx'),(2,'Orion'),(3,'Les As');
            CREATE TABLE Creneau(id_creneau INTEGER, heure_debut TEXT);
            INSERT INTO Creneau VALUES (1,'14:00:00'),(2,'16:00:00');
            CREATE TABLE Statut(id_statut INTEGER, nom TEXT);
            INSERT INTO Statut VALUES (1,'validee');
            CREATE TABLE Reservation(id_reservation INTEGER,id_scenario INTEGER,date_jeu TEXT,
                id_creneau INTEGER,id_equipe INTEGER,id_statut INTEGER);
            INSERT INTO Reservation VALUES (1,1,date('now','+1 day'),1,1,1),
                (2,2,date('now','+1 day'),1,2,1),(3,1,date('now','+1 day'),2,3,1);
            CREATE TABLE Seance(id_seance INTEGER PRIMARY KEY,id_reservation INTEGER,id_responsable INTEGER,id_mallette INTEGER);
            CREATE TABLE Mallette(id_mallette INTEGER PRIMARY KEY,id_scenario INTEGER,id_preparateur INTEGER);
            CREATE TABLE Enigme(id_enigme INTEGER PRIMARY KEY, nom_enigme TEXT,id_mallette INTEGER,consigne TEXT,solution TEXT);
            CREATE TABLE Accessoire(id_accessoire INTEGER PRIMARY KEY,nom_accessoire TEXT,quantite INTEGER,
                operationnel INTEGER,id_enigme INTEGER,id_mallette INTEGER,id_cat_accessoire INTEGER,commentaire TEXT);
            SQL);
        if (!isset($_SESSION['atelier'])) {
            $bd->exec(<<<'SQL'
                INSERT INTO Seance VALUES (1,1,2,NULL),(2,2,2,NULL),(3,3,2,NULL);
                INSERT INTO Mallette VALUES (1,1,1);
                INSERT INTO Enigme VALUES
                    (1,'Le message invisible',1,'Éclairer la feuille','NORD'),
                    (2,'Écriture miroir',NULL,'Lire le texte inversé','Le temps est la clé'),
                    (3,'Le filtre rouge',NULL,'Superposer le filtre','9'),
                    (4,'Les nombres cachés',NULL,'Trouver trois chiffres','472');
                INSERT INTO Accessoire(id_accessoire,nom_accessoire,quantite,operationnel,id_enigme,id_mallette) VALUES
                    (1,'Lampe UV',1,1,1,1),(2,'Stylo invisible',1,1,1,1),
                    (3,'Boîte cadenassable',2,1,NULL,NULL),(4,'Miroir',1,1,2,NULL),
                    (5,'Filtre rouge',1,0,3,NULL),(6,'Cadenas à code',2,1,4,NULL);
                SQL);
        } else {
            foreach (self::TABLES as $table) {
                foreach ($_SESSION['atelier'][$table] as $ligne) {
                    if ($table === 'Accessoire') {
                        $ligne = array_pad($ligne, 8, null);
                    }
                    $params = implode(',', array_fill(0, count($ligne), '?'));
                    $bd->prepare("INSERT INTO $table VALUES ($params)")->execute($ligne);
                }
            }
        }
        return $bd;
    }

    public static function conserver(PDO $bd): void
    {
        foreach (self::TABLES as $table) {
            $_SESSION['atelier'][$table] = $bd->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_NUM);
        }
    }
}
