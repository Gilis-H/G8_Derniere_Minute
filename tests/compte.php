<?php
require __DIR__ . '/../app/models/ReservationModele.php';
require __DIR__ . '/../app/controllers/CompteController.php';
session_save_path(sys_get_temp_dir());
if (!session_start()) throw new RuntimeException('Session indisponible');
$db = new PDO('sqlite::memory:');
$db->exec("CREATE TABLE Client(id_client, email, mdp);
CREATE TABLE Reservation(id_client INTEGER, date_jeu, nb_participants, id_creneau, id_scenario, id_statut, id_equipe);
CREATE TABLE Creneau(id_creneau, heure_debut);
CREATE TABLE Scenario(id_scenario, nom);
CREATE TABLE Statut(id_statut, nom);
CREATE TABLE Equipe(id_equipe, nom_equipe);
INSERT INTO Creneau VALUES(1,'12:00');
INSERT INTO Scenario VALUES(1,'Manoir');
INSERT INTO Statut VALUES(1,'En attente');
INSERT INTO Equipe VALUES(1,'A'),(2,'B');
INSERT INTO Reservation VALUES(1,'2026-12-19',3,1,1,1,1),(2,'2026-12-20',4,1,1,1,2)");
$db->prepare("INSERT INTO Client VALUES(1,'test@example.org',?)")->execute([password_hash('exemple123', PASSWORD_DEFAULT)]);
$m = new ReservationModele($db);
$c = new CompteController($m);
function verifier($ok) {
    if (!$ok) throw new RuntimeException('Échec du test client');
}
verifier($m->authentifierClient('test@example.org','erreur') === null);
verifier($m->authentifierClient('inconnu@example.org','exemple123') === null);
verifier($m->authentifierClient('test@example.org','exemple123') === 1);
$c->connecter(1);
verifier(array_column($m->historiqueClient($_SESSION['client']), 'nom_equipe') === ['A']);
verifier(array_column($m->historiqueClient(2), 'nom_equipe') === ['B']);
verifier(!$m->historiqueClient(3));
$_SESSION['activite'] -= 1801;
$c->traiter();
verifier(!isset($_SESSION['client']));
session_destroy();
echo "OK compte, historique et expiration\n";
