<?php

require_once __DIR__ . '/../models/ReservationValidator.php';
require_once __DIR__ . '/../models/ReservationModele.php';
require_once __DIR__ . '/../services/reservation_service.php';

class ReservationController
{
    private $reservationService;
    private $reservationValidator;

    /**
     * Reçoit le service utilisé par le contrôleur, ou en crée un par défaut.
     */
    public function __construct($reservationService = null)
    {
        $this->reservationService = $reservationService === null
            ? new ReservationService()
            : $reservationService;
        $this->reservationValidator = new ReservationValidator();
    }

    /**
     * Délègue au service la recherche des créneaux par date et scénario.
     */
    public function obtenirCreneauxDisponibles($date, $scenario)
    {
        return $this->reservationService->obtenirCreneauxDisponibles($date, $scenario);
    }

    /**
     * Orchestre le parcours : contrôleur -> validateur, puis service si les données sont valides.
     * L'état retourné est ensuite transmis par le point d'entrée à VueFormulaire.
     */
    public function traiter($methode, $requete, $donnees, $jetonCsrf = null)
    {
        $etat = array(
            'prenom' => '',
            'nom' => '',
            'email' => '',
            'mot_de_passe' => '',
            'nom_equipe' => '',
            'nb_participants' => 1,
            'date' => '',
            'creneau' => '',
            'scenario' => '',
            'erreurs' => array(),
            'form_correct' => false,
            'reservation' => null,
            'etape' => 'date',
            'creneaux_disponibles' => array(),
            'disponibilites_configurees' => false,
            'message_disponibilites' => '',
            'scenarios_autorises' => $this->reservationValidator->obtenirScenariosAutorises()
        );

        if ($methode === 'GET' && isset($requete['etape']) && $requete['etape'] === 'creneaux') {
            $validationDate = $this->reservationValidator->validerDate(
                isset($requete['date']) ? $requete['date'] : ''
            );
            $validationScenario = $this->reservationValidator->validerScenario(
                isset($requete['scenario']) ? $requete['scenario'] : ''
            );
            $etat['date'] = $validationDate['valeur'];
            $etat['scenario'] = $validationScenario['valeur'];

            if ($validationDate['erreur'] !== null) {
                $etat['erreurs']['date'] = $validationDate['erreur'];
            }

            if ($validationScenario['erreur'] !== null) {
                $etat['erreurs']['scenario'] = $validationScenario['erreur'];
            }

            if (!empty($etat['erreurs'])) {
                return $etat;
            }

            $etat['etape'] = 'creneaux';

            if (!$this->reservationService->modeleDisponible()) {
                $etat['message_disponibilites'] = 'La vérification des créneaux sera disponible lorsque le modèle de réservation sera connecté.';
                return $etat;
            }

            try {
                $etat['creneaux_disponibles'] = $this->obtenirCreneauxDisponibles($etat['date'], $etat['scenario']);
            } catch (ReservationCatalogueException $exception) {
                $etat['message_disponibilites'] = $exception->getMessage();
                return $etat;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $etat['message_disponibilites'] = 'Les disponibilités ne peuvent pas être chargées pour le moment.';
                return $etat;
            }
            $etat['disponibilites_configurees'] = true;

            if (!empty($etat['creneaux_disponibles'])) {
                $etat['etape'] = 'reservation';
            }

            return $etat;
        }

        if ($methode !== 'POST' || !isset($donnees['etape']) || $donnees['etape'] !== 'enregistrement') {
            return $etat;
        }

        if (
            !is_string($jetonCsrf)
            || !isset($donnees['jeton_csrf'])
            || !is_string($donnees['jeton_csrf'])
            || !hash_equals($jetonCsrf, $donnees['jeton_csrf'])
        ) {
            $etat['erreurs']['securite'] = 'Le formulaire a expiré. Veuillez le soumettre à nouveau.';
            return $etat;
        }

        $validation = $this->reservationValidator->valider($donnees);
        $etat['prenom'] = $validation['valeurs']['prenom'];
        $etat['nom'] = $validation['valeurs']['nom'];
        $etat['email'] = $validation['valeurs']['email'];
        $etat['nom_equipe'] = $validation['valeurs']['nom_equipe'];
        $etat['nb_participants'] = $validation['valeurs']['nb_participants'];
        $etat['date'] = $validation['valeurs']['date'];
        $etat['creneau'] = $validation['valeurs']['creneau'];
        $etat['scenario'] = $validation['valeurs']['scenario'];
        $etat['erreurs'] = $validation['erreurs'];
        $etat['etape'] = 'reservation';

        if (!empty($etat['erreurs'])) {
            $validationDate = $this->reservationValidator->validerDate($etat['date']);
            if ($validationDate['erreur'] !== null) {
                $etat['etape'] = 'date';
                $etat['date'] = $validationDate['valeur'];
                return $etat;
            }

            $validationScenario = $this->reservationValidator->validerScenario($etat['scenario']);
            if ($validationScenario['erreur'] !== null) {
                $etat['etape'] = 'date';
                $etat['scenario'] = $validationScenario['valeur'];
                return $etat;
            }

            if (!$this->reservationService->modeleDisponible()) {
                $etat['etape'] = 'creneaux';
                $etat['message_disponibilites'] = 'La vérification des créneaux sera disponible lorsque le modèle de réservation sera connecté.';
                return $etat;
            }

            try {
                $etat['creneaux_disponibles'] = $this->obtenirCreneauxDisponibles($etat['date'], $etat['scenario']);
            } catch (ReservationCatalogueException $exception) {
                $etat['message_disponibilites'] = $exception->getMessage();
                return $etat;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $etat['message_disponibilites'] = 'Les disponibilités ne peuvent pas être chargées pour le moment.';
                return $etat;
            }
            $etat['disponibilites_configurees'] = true;
            if (empty($etat['creneaux_disponibles'])) {
                $etat['etape'] = 'creneaux';
                $etat['message_disponibilites'] = 'Aucun créneau disponible à cette date.';
            }

            return $etat;
        }

        if (!$this->reservationService->modeleDisponible()) {
            $etat['erreurs']['disponibilites'] = 'La réservation est bloquée tant que la disponibilité des créneaux ne peut pas être vérifiée.';
            $etat['etape'] = 'creneaux';
            $etat['message_disponibilites'] = $etat['erreurs']['disponibilites'];
            return $etat;
        }

        try {
            $etat['creneaux_disponibles'] = $this->obtenirCreneauxDisponibles($etat['date'], $etat['scenario']);
        } catch (ReservationCatalogueException $exception) {
            $etat['erreurs']['disponibilites'] = $exception->getMessage();
            $etat['etape'] = 'creneaux';
            $etat['message_disponibilites'] = $exception->getMessage();
            return $etat;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $etat['erreurs']['disponibilites'] = 'Les disponibilités ne peuvent pas être chargées pour le moment.';
            $etat['message_disponibilites'] = $etat['erreurs']['disponibilites'];
            $etat['etape'] = 'creneaux';
            return $etat;
        }
        $etat['disponibilites_configurees'] = true;

        if (!in_array($etat['creneau'], $etat['creneaux_disponibles'], true)) {
            $etat['erreurs']['creneau'] = 'Ce créneau n’est plus disponible. Veuillez en choisir un autre.';
            return $etat;
        }

        $etat['reservation'] = $this->reservationService->creerReservation($validation['valeurs']);

        try {
            $enregistrementReussi = $this->reservationService->enregistrerSiDisponible(
                $etat['reservation'],
                $validation['valeurs']['mot_de_passe']
            );
        } catch (ReservationAuthentificationException $exception) {
            $etat['erreurs']['mot_de_passe'] = $exception->getMessage();
            return $etat;
        } catch (ReservationCatalogueException $exception) {
            $etat['erreurs']['disponibilites'] = $exception->getMessage();
            $etat['message_disponibilites'] = $exception->getMessage();
            return $etat;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $etat['erreurs']['enregistrement'] = 'Une erreur de base de données a empêché la réservation. Veuillez réessayer.';
            return $etat;
        }

        if (!$enregistrementReussi) {
            $etat['reservation'] = null;
            $etat['erreurs']['creneau'] = 'Ce créneau vient d’être réservé. Veuillez en choisir un autre.';
            try {
                $etat['creneaux_disponibles'] = $this->obtenirCreneauxDisponibles($etat['date'], $etat['scenario']);
            } catch (ReservationCatalogueException $exception) {
                $etat['message_disponibilites'] = $exception->getMessage();
                return $etat;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $etat['message_disponibilites'] = 'Les disponibilités ne peuvent pas être chargées pour le moment.';
                return $etat;
            }
            if (empty($etat['creneaux_disponibles'])) {
                $etat['etape'] = 'creneaux';
                $etat['message_disponibilites'] = 'Aucun créneau disponible à cette date.';
            }
            return $etat;
        }

        $etat['form_correct'] = true;
        $etat['etape'] = 'confirmation';
        return $etat;
    }
}
