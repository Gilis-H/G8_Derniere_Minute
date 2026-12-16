<?php

class ReservationValidator
{
    /**
     * Nettoie et valide les champs du formulaire; le contrôleur appelle cette méthode avant le service.
     */
    public function valider($donnees)
    {
        $valeurs = array(
            'prenom' => '',
            'nom' => '',
            'email' => '',
            'date' => '',
            'creneau' => ''
        );

        foreach ($valeurs as $champ => $valeur) {
            if (isset($donnees[$champ]) && is_string($donnees[$champ])) {
                $valeurs[$champ] = strip_tags(trim($donnees[$champ]));
            }
        }

        $erreurs = array();

        if ($valeurs['prenom'] === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }

        if ($valeurs['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        if ($valeurs['email'] === '') {
            $erreurs['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (!preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $valeurs['email'])) {
            $erreurs['email'] = "L'adresse e-mail n'est pas valide.";
        }

        $validationDate = $this->validerDate($valeurs['date']);
        $valeurs['date'] = $validationDate['valeur'];

        if ($validationDate['erreur'] !== null) {
            $erreurs['date'] = $validationDate['erreur'];
        }

        if ($valeurs['creneau'] === '') {
            $erreurs['creneau'] = 'Veuillez choisir un créneau horaire.';
        }

        return array(
            'valeurs' => $valeurs,
            'erreurs' => $erreurs
        );
    }

    /**
     * Valide la date reçue lors de la première étape du formulaire ou de sa soumission finale.
     */
    public function validerDate($date)
    {
        $valeur = is_string($date) ? strip_tags(trim($date)) : '';

        if ($valeur === '') {
            return array(
                'valeur' => '',
                'erreur' => 'La date de la séance est obligatoire.'
            );
        }

        $dateFormatee = DateTime::createFromFormat('!Y-m-d', $valeur);
        $erreursDate = DateTime::getLastErrors();

        if (
            $dateFormatee === false
            || $dateFormatee->format('Y-m-d') !== $valeur
            || ($erreursDate !== false && ($erreursDate['warning_count'] > 0 || $erreursDate['error_count'] > 0))
        ) {
            return array(
                'valeur' => $valeur,
                'erreur' => 'La date de la séance n’est pas valide.'
            );
        }

        return array(
            'valeur' => $valeur,
            'erreur' => null
        );
    }
}
