<?php

class ReservationValidator
{
    // Liste blanche pour le scenario
    private $scenariosAutorises = array(
        'pole nord',
        'espion',
        'zombie',
        'prison',
        'braquage',
        'ecole',
        'ferme'
    );

    /**
     * Nettoie et valide les champs; le contrôleur appelle cette méthode avant le service.
     */
    public function valider($donnees)
    {
        $valeurs = array(
            'prenom' => '',
            'nom' => '',
            'email' => '',
            'date' => '',
            'creneau' => '',
            'scenario' => '',
            'mot_de_passe' => '',
            'nom_equipe' => '',
            'nb_participants' => ''
        );

        foreach ($valeurs as $champ => $valeur) {
            if ($champ === 'scenario' || $champ === 'mot_de_passe' || $champ === 'nb_participants') {
                continue;
            }

            if (isset($donnees[$champ]) && is_string($donnees[$champ])) {
                $valeurs[$champ] = strip_tags(trim($donnees[$champ]));
            }
        }

        $valeurs['mot_de_passe'] = isset($donnees['mot_de_passe']) && is_string($donnees['mot_de_passe'])
            ? $donnees['mot_de_passe']
            : '';

        $erreurs = array();

        if ($valeurs['prenom'] === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        } elseif ($this->longueurCaracteres($valeurs['prenom']) > 100) {
            $erreurs['prenom'] = 'Le prénom ne peut pas dépasser 100 caractères.';
        }

        if ($valeurs['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif ($this->longueurCaracteres($valeurs['nom']) > 255) {
            $erreurs['nom'] = 'Le nom ne peut pas dépasser 255 caractères.';
        }

        if ($valeurs['email'] === '') {
            $erreurs['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (!preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $valeurs['email'])) {
            $erreurs['email'] = "L'adresse e-mail n'est pas valide.";
        } elseif ($this->longueurCaracteres($valeurs['email']) > 254) {
            $erreurs['email'] = "L'adresse e-mail ne peut pas dépasser 254 caractères.";
        }

        if (strlen($valeurs['mot_de_passe']) < 8 || strlen($valeurs['mot_de_passe']) > 72) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir entre 8 et 72 octets.';
        }

        if ($valeurs['nom_equipe'] === '') {
            $erreurs['nom_equipe'] = 'Le nom de l’équipe est obligatoire.';
        } elseif ($this->longueurCaracteres($valeurs['nom_equipe']) > 100) {
            $erreurs['nom_equipe'] = 'Le nom de l’équipe ne peut pas dépasser 100 caractères.';
        }

        $participants = isset($donnees['nb_participants']) ? $donnees['nb_participants'] : null;
        if (
            (is_int($participants) && $participants > 0 && $participants <= 4294967295)
            || (
                is_string($participants)
                && preg_match('/^[1-9][0-9]*$/D', $participants)
                && filter_var($participants, FILTER_VALIDATE_INT) !== false
                && (int) $participants <= 4294967295
            )
        ) {
            $valeurs['nb_participants'] = (int) $participants;
        } else {
            $erreurs['nb_participants'] = 'Le nombre de participants doit être un entier positif compatible avec la base.';
        }

        $validationDate = $this->validerDate($valeurs['date']);
        $valeurs['date'] = $validationDate['valeur'];

        if ($validationDate['erreur'] !== null) {
            $erreurs['date'] = $validationDate['erreur'];
        }

        if ($valeurs['creneau'] === '') {
            $erreurs['creneau'] = 'Veuillez choisir un créneau horaire.';
        }

        $validationScenario = $this->validerScenario(
            isset($donnees['scenario']) ? $donnees['scenario'] : ''
        );
        $valeurs['scenario'] = $validationScenario['valeur'];

        if ($validationScenario['erreur'] !== null) {
            $erreurs['scenario'] = $validationScenario['erreur'];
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

    /**
     * Accepte uniquement un scénario de la liste blanche utilisée par le formulaire.
     */
    public function validerScenario($scenario)
    {
        $valeur = is_string($scenario) ? trim($scenario) : '';

        if (!in_array($valeur, $this->scenariosAutorises, true)) {
            return array(
                'valeur' => $valeur,
                'erreur' => $valeur === ''
                    ? 'Veuillez choisir un scénario.'
                    : 'Le scénario choisi n’est pas autorisé.'
            );
        }

        return array(
            'valeur' => $valeur,
            'erreur' => null
        );
    }

    /**
     * Fournit à la vue les options issues de la même liste que la validation.
     */
    public function obtenirScenariosAutorises()
    {
        return $this->scenariosAutorises;
    }

    private function longueurCaracteres($valeur)
    {
        $longueur = preg_match_all('/./us', $valeur, $correspondances);

        return $longueur === false ? PHP_INT_MAX : $longueur;
    }
}
