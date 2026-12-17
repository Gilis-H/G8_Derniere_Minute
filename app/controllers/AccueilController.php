<?php

require_once __DIR__ . '/../models/ReservationStatutValidator.php';
require_once __DIR__ . '/../services/reservation_service.php';

class AccueilController
{
    private $reservationService;
    private $reservationStatutValidator;

    /**
     * Reçoit le service de réservation ou en crée un sans modèle de persistance.
     */
    public function __construct($reservationService = null)
    {
        $this->reservationService = $reservationService === null
            ? new ReservationService()
            : $reservationService;
        $this->reservationStatutValidator = new ReservationStatutValidator();
    }

    /**
     * Charge les réservations pour GET ou traite uniquement la réservation POSTée.
     */
    public function traiter($methode, $requete, $donnees, $jetonCsrf = null)
    {
        $etat = array(
            'reservations' => array(),
            'statuts_autorises' => $this->reservationStatutValidator->obtenirStatutsAutorises(),
            'erreurs' => array(),
            'reservation_modifiee' => null,
            'message' => '',
            'afficher_liste' => false,
            'afficher_resultat' => false
        );

        if ($methode === 'POST') {
            $etat['afficher_resultat'] = true;
            if (
                !is_string($jetonCsrf)
                || !isset($donnees['jeton_csrf'])
                || !is_string($donnees['jeton_csrf'])
                || !hash_equals($jetonCsrf, $donnees['jeton_csrf'])
            ) {
                $etat['erreurs']['securite'] = 'Le formulaire a expiré. Veuillez le soumettre à nouveau.';
                return $etat;
            }

            if (!isset($donnees['etape']) || $donnees['etape'] !== 'modifier_statut') {
                $etat['erreurs']['requete'] = 'La demande de modification n’est pas valide.';
                return $etat;
            }

            $validation = $this->reservationStatutValidator->valider(
                isset($donnees['id']) ? $donnees['id'] : null,
                isset($donnees['statut']) ? $donnees['statut'] : null
            );
            $etat['erreurs'] = $validation['erreurs'];
            if (!empty($etat['erreurs'])) {
                return $etat;
            }

            if (!$this->reservationService->modeleAccueilDisponible()) {
                $etat['erreurs']['modele'] = 'La modification sera disponible lorsque le modèle de réservation sera connecté.';
                return $etat;
            }

            try {
                $reservation = $this->reservationService->modifierStatut(
                    $validation['valeurs']['id'],
                    $validation['valeurs']['statut']
                );
            } catch (ReservationStatutEnregistrementException $exception) {
                $etat['erreurs']['modification'] = 'Le statut n’a pas pu être enregistré.';
                return $etat;
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $etat['erreurs']['modification'] = 'Une erreur de base de données a empêché la modification du statut.';
                return $etat;
            }

            if ($reservation === null) {
                $etat['erreurs']['reservation'] = 'La réservation demandée est introuvable.';
                return $etat;
            }

            $etat['reservation_modifiee'] = $reservation;
            $etat['message'] = 'Le statut de la réservation a été mis à jour.';
            return $etat;
        }

        if ($methode !== 'GET') {
            $etat['afficher_resultat'] = true;
            $etat['erreurs']['requete'] = 'Cette méthode de requête n’est pas prise en charge.';
            return $etat;
        }

        if (!$this->reservationService->modeleAccueilDisponible()) {
            $etat['message'] = 'La liste des réservations sera disponible lorsque le modèle de réservation sera connecté.';
            return $etat;
        }

        try {
            $etat['reservations'] = $this->reservationService->obtenirReservationsAffichables();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $etat['message'] = 'Les réservations ne peuvent pas être chargées pour le moment.';
            return $etat;
        }
        $etat['afficher_liste'] = true;
        return $etat;
    }
}
