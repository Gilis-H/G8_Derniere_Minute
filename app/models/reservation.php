<?php

class Reservation
{
    private $prenom;
    private $nom;
    private $email;
    private $date;
    private $creneau;

    public function __construct($prenom, $nom, $email, $date, $creneau)
    {
        $this->prenom = $prenom;
        $this->nom = $nom;
        $this->email = $email;
        $this->date = $date;
        $this->creneau = $creneau;
    }

    public function getPrenom()
    {
        return $this->prenom;
    }

    public function getNom()
    {
        return $this->nom;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getDate()
    {
        return $this->date;
    }

    public function getCreneau()
    {
        return $this->creneau;
    }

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
