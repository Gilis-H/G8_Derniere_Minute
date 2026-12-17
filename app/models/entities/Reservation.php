<?php

class Reservation
{
    private $prenom;
    private $nom;
    private $email;
    private $date;
    private $creneau;
    private $scenario;
    private $id;
    private $statut;
    private $nomEquipe;
    private $nombreParticipants;

    /**
     * Reçoit les données validées d'une réservation et ses métadonnées si elle existe déjà.
     */
    public function __construct(
        $prenom,
        $nom,
        $email,
        $date,
        $creneau,
        $scenario,
        $id = null,
        $statut = 'en_attente',
        $nomEquipe = '',
        $nombreParticipants = 1
    )
    {
        $this->prenom = $prenom;
        $this->nom = $nom;
        $this->email = $email;
        $this->date = $date;
        $this->creneau = $creneau;
        $this->scenario = $scenario;
        $this->id = $id;
        $this->statut = $statut;
        $this->nomEquipe = $nomEquipe;
        $this->nombreParticipants = $nombreParticipants;
    }

    /** Expose le prénom à la vue et à ReservationModele pour l'enregistrement. */
    public function getPrenom()
    {
        return $this->prenom;
    }

    /** Expose le nom à la vue et à ReservationModele pour l'enregistrement. */
    public function getNom()
    {
        return $this->nom;
    }

    /** Expose l'adresse e-mail à ReservationModele pour l'enregistrement. */
    public function getEmail()
    {
        return $this->email;
    }

    /** Expose la date choisie au service et à ReservationModele. */
    public function getDate()
    {
        return $this->date;
    }

    /** Expose le créneau choisi au service et à ReservationModele. */
    public function getCreneau()
    {
        return $this->creneau;
    }

    /** Expose le scénario sélectionné au service et au futur ReservationModele. */
    public function getScenario()
    {
        return $this->scenario;
    }

    /** Expose l'identifiant à la vue et à ReservationModele. */
    public function getId()
    {
        return $this->id;
    }

    /** Expose le statut actuel à la vue et à ReservationModele. */
    public function getStatut()
    {
        return $this->statut;
    }

    /** Applique un statut déjà validé par ReservationStatutValidator. */
    public function definirStatut($statut)
    {
        $this->statut = $statut;
    }

    /** Expose le nom d'équipe utilisé lors de la création de la réservation. */
    public function getNomEquipe()
    {
        return $this->nomEquipe;
    }

    /** Expose le nombre de participants enregistré avec la réservation. */
    public function getNombreParticipants()
    {
        return $this->nombreParticipants;
    }

    /** Exporte les données de l'entité en tableau, notamment pour ReservationModele. */
    public function toArray()
    {
        return array(
            'prenom' => $this->prenom,
            'nom' => $this->nom,
            'email' => $this->email,
            'date' => $this->date,
            'creneau' => $this->creneau,
            'scenario' => $this->scenario
        );
    }
}
