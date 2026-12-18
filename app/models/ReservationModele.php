<?php
require_once __DIR__ . '/ReglesReservation.php';

require_once __DIR__ . '/entities/Reservation.php';

class ReservationAuthentificationException extends RuntimeException
{
}

class ReservationCatalogueException extends RuntimeException
{
}

class ReservationModele
{
    private $connexion;
    private ?int $clientConfirme = null;

    public function clientConfirme(): ?int
    {
        return $this->clientConfirme;
    }

    public function authentifierClient(string $email, string $mdp): ?int
    {
        $q = $this->connexion->prepare('SELECT id_client, mdp FROM Client WHERE email = ?');
        $q->execute([$email]);
        $client = $q->fetch(PDO::FETCH_ASSOC);
        return $client && password_verify($mdp, $client['mdp']) ? (int)$client['id_client'] : null;
    }

    public function changerReservation(int $client, int $id, string $action, array $donnees): void
    {
        $this->connexion->beginTransaction();
        try {
            // Le verrou évite de modifier une demande que l’accueil vient de valider.
            $verrou = $this->connexion->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $q = $this->connexion->prepare('SELECT r.id_equipe, r.date_jeu, c.heure_debut, t.nom AS statut
                FROM Reservation r JOIN Creneau c ON c.id_creneau = r.id_creneau
                JOIN Statut t ON t.id_statut = r.id_statut
                WHERE r.id_reservation = ? AND r.id_client = ?'.$verrou);
            $q->execute([$id, $client]);
            $r = $q->fetch(PDO::FETCH_ASSOC);
            if (!$r || !in_array($action, ['modifier','annuler'], true)
                || !ReglesReservation::droits($r, time())[$action]) {
                throw new DomainException('Action indisponible. Vérifiez le statut et le délai de 24 h pour annuler.');
            }
            if ($action === 'annuler') {
                $q = $this->connexion->prepare('UPDATE Reservation SET id_statut = ?
                    WHERE id_reservation = ? AND id_client = ?');
                $q->execute([$this->trouverIdStatut('annulee'), $id, $client]);
            } else {
                [$date, $scenario, $heure, $nom, $nombre] = ReglesReservation::valider($donnees);
                $scenario = $this->trouverIdScenario($scenario);
                $heure = $this->trouverIdCreneau($heure);
                if ($this->creneauOccupe($date, $scenario, $heure)) {
                    throw new DomainException('Ce créneau est déjà réservé pour ce scénario.');
                }
                $q = $this->connexion->prepare('UPDATE Reservation SET date_jeu = ?, id_scenario = ?,
                    id_creneau = ?, nb_participants = ?
                    WHERE id_reservation = ? AND id_client = ?');
                $q->execute([$date, $scenario, $heure, $nombre, $id, $client]);
                $q = $this->connexion->prepare('UPDATE Equipe SET nom_equipe = ?
                    WHERE id_equipe = ? AND id_client = ?');
                $q->execute([$nom, $r['id_equipe'], $client]);
            }
            $this->connexion->commit();
        } catch (Throwable $e) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $e;
        }
    }

    public function historiqueClient(int $id): array
    {
        $q = $this->connexion->prepare(
            'SELECT r.id_reservation, r.date_jeu, c.heure_debut, s.nom AS scenario, t.nom AS statut,
                    e.nom_equipe, r.nb_participants
             FROM Reservation r
             JOIN Creneau c ON c.id_creneau = r.id_creneau
             JOIN Scenario s ON s.id_scenario = r.id_scenario
             JOIN Statut t ON t.id_statut = r.id_statut
             JOIN Equipe e ON e.id_equipe = r.id_equipe
             WHERE r.id_client = ?
             ORDER BY r.date_jeu DESC, c.heure_debut DESC'
        );
        $q->execute([$id]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Reçoit la connexion PDO créée par la configuration de l'application.
     */
    public function __construct(PDO $connexion)
    {
        $this->connexion = $connexion;
    }

    /**
     * Renvoie les heures déjà réservées pour un scénario et une date.
     */
    public function trouverCreneauxOccupes($date, $scenario)
    {
        $idScenario = $this->trouverIdScenario($scenario);
        $heuresProposees = array(
            '14:00',
            '15:00',
            '16:00',
            '17:00',
            '18:00',
            '19:00',
            '20:00'
        );
        $requeteCreneaux = $this->connexion->query(
            'SELECT TIME_FORMAT(heure_debut, \'%H:%i\') FROM Creneau'
        );
        $heuresConfigurees = $requeteCreneaux->fetchAll(PDO::FETCH_COLUMN);
        if (!empty(array_diff($heuresProposees, $heuresConfigurees))) {
            throw new ReservationCatalogueException(
                'Les créneaux proposés ne sont pas tous configurés. Exécute docs/scripts/db/seed_reservation_options.sql.'
            );
        }

        $requete = $this->connexion->prepare(
            'SELECT TIME_FORMAT(c.heure_debut, \'%H:%i\')
             FROM Reservation r
             INNER JOIN Creneau c ON c.id_creneau = r.id_creneau
             INNER JOIN Statut st ON st.id_statut = r.id_statut
             WHERE r.id_scenario = :id_scenario
               AND r.date_jeu = :date_jeu
               AND st.nom = \'validee\''
        );
        $requete->execute(array(
            'id_scenario' => $idScenario,
            'date_jeu' => $date
        ));

        return $requete->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Enregistre atomiquement le client, son équipe et la réservation si le créneau est libre.
     */
    public function enregistrerSiDisponible($reservation, $motDePasse)
    {
        if (!($reservation instanceof Reservation)) {
            throw new InvalidArgumentException('Une entité Reservation est requise.');
        }
        if (!is_string($motDePasse) || $motDePasse === '') {
            throw new InvalidArgumentException('Un mot de passe est requis.');
        }

        $idScenario = $this->trouverIdScenario($reservation->getScenario());
        $idCreneau = $this->trouverIdCreneau($reservation->getCreneau());
        $idStatut = $this->trouverIdStatut('en_attente');
        $verrou = hash('sha256', $reservation->getDate() . '|' . $idScenario . '|' . $idCreneau);
        $hachageMotDePasse = password_hash($motDePasse, PASSWORD_DEFAULT);
        if ($hachageMotDePasse === false) {
            throw new RuntimeException('Le mot de passe n’a pas pu être haché.');
        }

        $requeteVerrou = $this->connexion->prepare('SELECT GET_LOCK(:nom_verrou, 10)');
        $requeteVerrou->execute(array('nom_verrou' => $verrou));
        if ((int) $requeteVerrou->fetchColumn() !== 1) {
            throw new RuntimeException('Le verrou de réservation n’a pas pu être obtenu.');
        }

        try {
            if (!$this->connexion->beginTransaction()) {
                throw new RuntimeException('La transaction de réservation n’a pas pu démarrer.');
            }

            if ($this->creneauOccupe($reservation->getDate(), $idScenario, $idCreneau)) {
                $this->connexion->rollBack();
                return false;
            }

            $idClient = $this->trouverOuCreerClient($reservation, $motDePasse, $hachageMotDePasse);
            $idEquipe = $this->trouverOuCreerEquipe($reservation, $idClient);

            $requeteReservation = $this->connexion->prepare(
                'INSERT INTO Reservation
                    (id_creneau, id_equipe, id_client, id_statut, id_scenario, date_jeu, nb_participants)
                 VALUES
                    (:id_creneau, :id_equipe, :id_client, :id_statut, :id_scenario, :date_jeu, :nb_participants)'
            );
            $requeteReservation->execute(array(
                'id_creneau' => $idCreneau,
                'id_equipe' => $idEquipe,
                'id_client' => $idClient,
                'id_statut' => $idStatut,
                'id_scenario' => $idScenario,
                'date_jeu' => $reservation->getDate(),
                'nb_participants' => $reservation->getNombreParticipants()
            ));

            if (!$this->connexion->commit()) {
                if ($this->connexion->inTransaction()) {
                    $this->connexion->rollBack();
                }
                throw new RuntimeException('La transaction de réservation n’a pas pu être validée.');
            }
            $this->clientConfirme = $idClient;
            return true;
        } catch (ReservationAuthentificationException $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        } catch (PDOException $exception) {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
            throw $exception;
        } finally {
            $requeteDeverrouillage = $this->connexion->prepare('SELECT RELEASE_LOCK(:nom_verrou)');
            $requeteDeverrouillage->execute(array('nom_verrou' => $verrou));
            if ((int) $requeteDeverrouillage->fetchColumn() !== 1) {
                throw new RuntimeException('Le verrou de réservation n’a pas pu être libéré.');
            }
        }
    }

    /**
     * Renvoie les réservations à venir, avec les demandes en attente en premier.
     */
    public function trouverReservationsAffichables()
    {
        $requete = $this->connexion->query(
            'SELECT
                r.id_reservation,
                cl.prenom,
                cl.nom,
                cl.email,
                r.date_jeu,
                TIME_FORMAT(cr.heure_debut, \'%H:%i\') AS heure_debut,
                sc.nom AS scenario,
                st.nom AS statut,
                eq.nom_equipe,
                r.nb_participants
             FROM Reservation r
             INNER JOIN Client cl ON cl.id_client = r.id_client
             INNER JOIN Equipe eq ON eq.id_equipe = r.id_equipe
                 AND eq.id_client = r.id_client
             INNER JOIN Creneau cr ON cr.id_creneau = r.id_creneau
             INNER JOIN Scenario sc ON sc.id_scenario = r.id_scenario
             INNER JOIN Statut st ON st.id_statut = r.id_statut
             WHERE r.date_jeu >= CURDATE()
             ORDER BY (st.nom = \'en_attente\') DESC, r.date_jeu ASC, cr.heure_debut ASC'
        );

        $reservations = array();
        foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $reservations[] = $this->hydraterReservation($ligne);
        }

        return $reservations;
    }

    /**
     * Charge une réservation complète par son identifiant.
     */
    public function trouverParId($id)
    {
        $requete = $this->connexion->prepare(
            'SELECT
                r.id_reservation,
                cl.prenom,
                cl.nom,
                cl.email,
                r.date_jeu,
                TIME_FORMAT(cr.heure_debut, \'%H:%i\') AS heure_debut,
                sc.nom AS scenario,
                st.nom AS statut,
                eq.nom_equipe,
                r.nb_participants
             FROM Reservation r
             INNER JOIN Client cl ON cl.id_client = r.id_client
             INNER JOIN Equipe eq ON eq.id_equipe = r.id_equipe
                 AND eq.id_client = r.id_client
             INNER JOIN Creneau cr ON cr.id_creneau = r.id_creneau
             INNER JOIN Scenario sc ON sc.id_scenario = r.id_scenario
             INNER JOIN Statut st ON st.id_statut = r.id_statut
             WHERE r.id_reservation = :id_reservation
             LIMIT 1'
        );
        $requete->execute(array('id_reservation' => $id));
        $ligne = $requete->fetch(PDO::FETCH_ASSOC);

        return $ligne === false ? null : $this->hydraterReservation($ligne);
    }

    /**
     * Met à jour le statut sans imposer de transition depuis le statut actuel.
     */
    public function enregistrerStatut($reservation)
    {
        if (!($reservation instanceof Reservation) || !is_int($reservation->getId()) || $reservation->getId() < 1) {
            throw new InvalidArgumentException('Une réservation persistée avec un identifiant valide est requise.');
        }

        $requete = $this->connexion->prepare(
            'UPDATE Reservation
             SET id_statut = (
                 SELECT id_statut FROM Statut WHERE nom = :nom_statut
             )
             WHERE id_reservation = :id_reservation'
        );
        $requete->execute(array(
            'nom_statut' => $reservation->getStatut(),
            'id_reservation' => $reservation->getId()
        ));

        if ($requete->rowCount() > 0) {
            return true;
        }

        $requeteStatut = $this->connexion->prepare(
            'SELECT st.nom
             FROM Reservation r
             INNER JOIN Statut st ON st.id_statut = r.id_statut
             WHERE r.id_reservation = :id_reservation'
        );
        $requeteStatut->execute(array('id_reservation' => $reservation->getId()));
        $statutEnregistre = $requeteStatut->fetchColumn();

        return $statutEnregistre !== false && $statutEnregistre === $reservation->getStatut();
    }

    private function hydraterReservation($ligne)
    {
        return new Reservation(
            $ligne['prenom'],
            $ligne['nom'],
            $ligne['email'],
            $ligne['date_jeu'],
            $ligne['heure_debut'],
            $ligne['scenario'],
            (int) $ligne['id_reservation'],
            $ligne['statut'],
            $ligne['nom_equipe'],
            (int) $ligne['nb_participants']
        );
    }

    private function trouverIdScenario($scenario)
    {
        $requete = $this->connexion->prepare('SELECT id_scenario FROM Scenario WHERE nom = :nom LIMIT 1');
        $requete->execute(array('nom' => $scenario));
        $id = $requete->fetchColumn();

        if ($id === false) {
            throw new ReservationCatalogueException(
                'Le scénario n’est pas encore présent dans la base. Exécute docs/scripts/db/seed_reservation_options.sql.'
            );
        }

        return (int) $id;
    }

    private function trouverIdCreneau($creneau)
    {
        $requete = $this->connexion->prepare(
            'SELECT id_creneau FROM Creneau WHERE heure_debut = :heure_debut LIMIT 1'
        );
        $requete->execute(array('heure_debut' => $creneau));
        $id = $requete->fetchColumn();

        if ($id === false) {
            throw new ReservationCatalogueException(
                'Ce créneau n’est pas encore configuré dans la base. Exécute docs/scripts/db/seed_reservation_options.sql.'
            );
        }

        return (int) $id;
    }

    private function trouverIdStatut($statut)
    {
        $requete = $this->connexion->prepare('SELECT id_statut FROM Statut WHERE nom = :nom LIMIT 1');
        $requete->execute(array('nom' => $statut));
        $id = $requete->fetchColumn();

        if ($id === false) {
            throw new ReservationCatalogueException('Le statut initial « en_attente » manque dans la table Statut.');
        }

        return (int) $id;
    }

    private function creneauOccupe($date, $idScenario, $idCreneau)
    {
        $requete = $this->connexion->prepare(
            'SELECT 1 FROM Reservation r
             INNER JOIN Statut st ON st.id_statut = r.id_statut
             WHERE r.date_jeu = :date_jeu
               AND r.id_scenario = :id_scenario
               AND r.id_creneau = :id_creneau
               AND st.nom = \'validee\'
             LIMIT 1'
        );
        $requete->execute(array(
            'date_jeu' => $date,
            'id_scenario' => $idScenario,
            'id_creneau' => $idCreneau
        ));

        return $requete->fetchColumn() !== false;
    }

    private function trouverOuCreerClient($reservation, $motDePasse, $hachageMotDePasse)
    {
        $requeteClient = $this->connexion->prepare(
            'SELECT id_client, mdp FROM Client WHERE email = :email LIMIT 1 FOR UPDATE'
        );
        $requeteClient->execute(array('email' => $reservation->getEmail()));
        $client = $requeteClient->fetch(PDO::FETCH_ASSOC);

        if ($client !== false) {
            if (!password_verify($motDePasse, $client['mdp'])) {
                throw new ReservationAuthentificationException('L’adresse e-mail ou le mot de passe est incorrect.');
            }

            $requeteMiseAJour = $this->connexion->prepare(
                'UPDATE Client SET nom = :nom, prenom = :prenom WHERE id_client = :id_client'
            );
            $requeteMiseAJour->execute(array(
                'nom' => $reservation->getNom(),
                'prenom' => $reservation->getPrenom(),
                'id_client' => $client['id_client']
            ));

            return (int) $client['id_client'];
        }

        $requeteCreation = $this->connexion->prepare(
            'INSERT INTO Client (nom, prenom, email, mdp)
             VALUES (:nom, :prenom, :email, :mdp)'
        );
        $requeteCreation->execute(array(
            'nom' => $reservation->getNom(),
            'prenom' => $reservation->getPrenom(),
            'email' => $reservation->getEmail(),
            'mdp' => $hachageMotDePasse
        ));

        return (int) $this->connexion->lastInsertId();
    }

    private function trouverOuCreerEquipe($reservation, $idClient)
    {
        $requeteEquipe = $this->connexion->prepare(
            'SELECT id_equipe FROM Equipe WHERE id_client = :id_client LIMIT 1 FOR UPDATE'
        );
        $requeteEquipe->execute(array('id_client' => $idClient));
        $idEquipe = $requeteEquipe->fetchColumn();

        if ($idEquipe !== false) {
            $requeteMiseAJour = $this->connexion->prepare(
                'UPDATE Equipe SET nom_equipe = :nom_equipe WHERE id_equipe = :id_equipe'
            );
            $requeteMiseAJour->execute(array(
                'nom_equipe' => $reservation->getNomEquipe(),
                'id_equipe' => $idEquipe
            ));

            return (int) $idEquipe;
        }

        $requeteCreation = $this->connexion->prepare(
            'INSERT INTO Equipe (id_client, nom_equipe) VALUES (:id_client, :nom_equipe)'
        );
        $requeteCreation->execute(array(
            'id_client' => $idClient,
            'nom_equipe' => $reservation->getNomEquipe()
        ));

        return (int) $this->connexion->lastInsertId();
    }
}
