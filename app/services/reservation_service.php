<?php

require_once __DIR__ . '/../models/entities/Reservation.php';
require_once __DIR__ . '/../models/ReservationStatutValidator.php';

class ReservationStatutEnregistrementException extends RuntimeException
{
}

class ReservationService
{
    private $reservationModele;
    private $creneauxProposes = array(
        '14:00',
        '15:00',
        '16:00',
        '17:00',
        '18:00',
        '19:00',
        '20:00'
    );

    /**
     * Reçoit le modèle qui lira les créneaux occupés pour une date et un scénario, puis enregistrera.
     */
    public function __construct($reservationModele = null)
    {
        $this->reservationModele = $reservationModele;
    }

    /**
     * Indique si le modèle fournit les deux opérations attendues par le service.
     */
    public function modeleDisponible()
    {
        return is_object($this->reservationModele)
            && method_exists($this->reservationModele, 'trouverCreneauxOccupes')
            && method_exists($this->reservationModele, 'enregistrerSiDisponible');
    }

    /**
     * Appelle le modèle pour lire les créneaux occupés pour une date et un scénario, puis filtre.
     */
    public function obtenirCreneauxDisponibles($date, $scenario)
    {
        if (!$this->dateEstValide($date)) {
            throw new InvalidArgumentException('La date fournie n’est pas valide.');
        }

        if (!is_string($scenario) || trim($scenario) === '') {
            throw new InvalidArgumentException('Un scénario valide est requis pour rechercher les créneaux.');
        }

        if (!$this->modeleDisponible()) {
            throw new LogicException('Le modèle de réservation n’est pas configuré.');
        }

        $creneauxOccupes = $this->reservationModele->trouverCreneauxOccupes($date, $scenario);

        return $this->calculerCreneauxDisponibles($date, $scenario, $creneauxOccupes);
    }

    /**
     * Retire les créneaux occupés pour ce scénario des horaires proposés par le service.
     */
    public function calculerCreneauxDisponibles($date, $scenario, $creneauxOccupes)
    {
        if (!$this->dateEstValide($date)) {
            throw new InvalidArgumentException('La date fournie n’est pas valide.');
        }

        if (!is_string($scenario) || trim($scenario) === '') {
            throw new InvalidArgumentException('Un scénario valide est requis pour calculer les créneaux.');
        }

        $creneauxOccupes = $this->normaliserCreneaux($creneauxOccupes);

        return array_values(array_diff($this->creneauxProposes, $creneauxOccupes));
    }

    /**
     * Construit l'entité Reservation à partir des données déjà validées par le contrôleur.
     */
    public function creerReservation($donneesValidees)
    {
        if (!is_array($donneesValidees)) {
            throw new InvalidArgumentException('Les données de réservation doivent être un tableau.');
        }

        $champs = array(
            'prenom',
            'nom',
            'email',
            'date',
            'creneau',
            'scenario',
            'nom_equipe',
            'nb_participants'
        );

        foreach ($champs as $champ) {
            if (!isset($donneesValidees[$champ])) {
                throw new InvalidArgumentException('Les données validées doivent contenir le champ ' . $champ . '.');
            }
        }

        foreach (array('prenom', 'nom', 'email', 'creneau', 'scenario', 'nom_equipe') as $champ) {
            if (!is_string($donneesValidees[$champ]) || trim($donneesValidees[$champ]) === '') {
                throw new InvalidArgumentException('Le champ ' . $champ . ' doit être une chaîne non vide.');
            }
        }

        if (
            !is_int($donneesValidees['nb_participants'])
            || $donneesValidees['nb_participants'] < 1
            || $donneesValidees['nb_participants'] > 4294967295
        ) {
            throw new InvalidArgumentException('Le nombre de participants doit être un entier supérieur à zéro.');
        }

        if (!$this->dateEstValide($donneesValidees['date'])) {
            throw new InvalidArgumentException('La date fournie n’est pas valide.');
        }

        return new Reservation(
            $donneesValidees['prenom'],
            $donneesValidees['nom'],
            $donneesValidees['email'],
            $donneesValidees['date'],
            $donneesValidees['creneau'],
            $donneesValidees['scenario'],
            null,
            'en_attente',
            $donneesValidees['nom_equipe'],
            $donneesValidees['nb_participants']
        );
    }

    /**
     * Délègue l'enregistrement au modèle et renvoie son résultat au contrôleur.
     */
    public function enregistrerSiDisponible($reservation, $motDePasse)
    {
        if (!$this->modeleDisponible()) {
            throw new LogicException('Le modèle de réservation n’est pas configuré.');
        }

        if (!($reservation instanceof Reservation)) {
            throw new InvalidArgumentException('Une entité Reservation est requise.');
        }

        if (!is_string($motDePasse) || $motDePasse === '') {
            throw new InvalidArgumentException('Un mot de passe est requis pour enregistrer le client.');
        }

        $resultat = $this->reservationModele->enregistrerSiDisponible($reservation, $motDePasse);

        if (!is_bool($resultat)) {
            throw new UnexpectedValueException('Le modèle doit renvoyer un résultat booléen.');
        }

        return $resultat;
    }

    /**
     * Indique si le modèle fournit les opérations de lecture et de mise à jour des statuts.
     */
    public function modeleAccueilDisponible()
    {
        return is_object($this->reservationModele)
            && method_exists($this->reservationModele, 'trouverReservationsAffichables')
            && method_exists($this->reservationModele, 'trouverParId')
            && method_exists($this->reservationModele, 'enregistrerStatut');
    }

    /**
     * Demande au modèle les réservations à venir triées selon les règles de la page d'accueil.
     * Le modèle doit exclure les dates passées et placer les réservations en attente en premier,
     * puis ordonner les réservations par date de séance croissante.
     */
    public function obtenirReservationsAffichables()
    {
        if (!$this->modeleAccueilDisponible()) {
            throw new LogicException('Le modèle de réservation pour la page d’accueil n’est pas configuré.');
        }

        $reservations = $this->reservationModele->trouverReservationsAffichables();

        if (!is_array($reservations)) {
            throw new UnexpectedValueException('Le modèle doit renvoyer un tableau de réservations.');
        }

        $validateurStatut = new ReservationStatutValidator();
        foreach ($reservations as $reservation) {
            if (!($reservation instanceof Reservation)) {
                throw new UnexpectedValueException('Chaque résultat du modèle doit être une entité Reservation.');
            }

            $validation = $validateurStatut->valider($reservation->getId(), $reservation->getStatut());
            if (!empty($validation['erreurs'])) {
                throw new UnexpectedValueException('Le modèle a renvoyé une réservation avec des métadonnées invalides.');
            }
        }

        return $reservations;
    }

    /**
     * Valide le statut, charge la réservation puis délègue sa sauvegarde au modèle.
     */
    public function modifierStatut($id, $statut)
    {
        $validateurStatut = new ReservationStatutValidator();
        $validation = $validateurStatut->valider($id, $statut);
        if (!empty($validation['erreurs'])) {
            throw new InvalidArgumentException('L’identifiant ou le statut de réservation n’est pas valide.');
        }

        if (!$this->modeleAccueilDisponible()) {
            throw new LogicException('Le modèle de réservation pour la page d’accueil n’est pas configuré.');
        }

        $reservation = $this->reservationModele->trouverParId($validation['valeurs']['id']);
        if ($reservation === null) {
            return null;
        }
        if (!($reservation instanceof Reservation)) {
            throw new UnexpectedValueException('Le modèle doit renvoyer une entité Reservation ou null.');
        }

        $validationReservation = $validateurStatut->valider($reservation->getId(), $reservation->getStatut());
        if (
            !empty($validationReservation['erreurs'])
            || $validationReservation['valeurs']['id'] !== $validation['valeurs']['id']
        ) {
            throw new UnexpectedValueException('Le modèle a renvoyé une réservation avec des métadonnées invalides.');
        }

        $reservation->definirStatut($validation['valeurs']['statut']);
        $resultat = $this->reservationModele->enregistrerStatut($reservation);
        if (!is_bool($resultat)) {
            throw new UnexpectedValueException('Le modèle doit renvoyer un résultat booléen.');
        }
        if (!$resultat) {
            throw new ReservationStatutEnregistrementException('Le modèle n’a pas pu enregistrer le nouveau statut.');
        }

        return $reservation;
    }

    /**
     * Vérifie et déduplique la liste de créneaux reçue du modèle.
     */
    private function normaliserCreneaux($creneaux)
    {
        if (!is_array($creneaux)) {
            throw new InvalidArgumentException('La liste des créneaux doit être un tableau.');
        }

        $resultat = array();

        foreach ($creneaux as $creneau) {
            if (!is_string($creneau) || trim($creneau) === '') {
                throw new InvalidArgumentException('Chaque créneau doit être une chaîne non vide.');
            }

            $resultat[] = trim($creneau);
        }

        return array_values(array_unique($resultat));
    }

    /**
     * Vérifie qu'une date respecte le format YYYY-MM-DD et correspond à un jour réel.
     */
    private function dateEstValide($date)
    {
        if (!is_string($date) || $date === '') {
            return false;
        }

        $dateFormatee = DateTime::createFromFormat('!Y-m-d', $date);
        $erreurs = DateTime::getLastErrors();

        return $dateFormatee !== false
            && $dateFormatee->format('Y-m-d') === $date
            && ($erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0));
    }
}
