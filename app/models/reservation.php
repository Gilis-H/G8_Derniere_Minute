<?php

class Reservation
{
    private $prenom;
    private $nom;
    private $email;
    private $date;
    private $creneau;

    /**
     * Reçoit les valeurs préparées par ReservationService pour représenter une réservation.
     */
    public function __construct($prenom, $nom, $email, $date, $creneau)
    {
        $this->prenom = $prenom;
        $this->nom = $nom;
        $this->email = $email;
        $this->date = $date;
        $this->creneau = $creneau;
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

    /** Exporte les données de l'entité en tableau, notamment pour ReservationModele. */
    public function toArray()
    {
        return array(
            'prenom' => $this->prenom,
            'nom' => $this->nom,
            'email' => $this->email,
            'date' => $this->date,
            'creneau' => $this->creneau
        );
    }
}
