<?php

class ReservationStatutValidator
{
    private $statutsAutorises = array(
        'validee',
        'refusee',
        'en_attente',
        'terminee',
        'annulee'
    );

    /**
     * Valide l'identifiant et le statut soumis par le formulaire de modification.
     */
    public function valider($identifiant, $statut)
    {
        $erreurs = array();
        $idValide = false;
        $identifiantNormalise = null;

        if (is_int($identifiant) && $identifiant > 0) {
            $idValide = true;
            $identifiantNormalise = $identifiant;
        } elseif (
            is_string($identifiant)
            && preg_match('/^[1-9][0-9]*$/D', $identifiant)
            && filter_var($identifiant, FILTER_VALIDATE_INT) !== false
        ) {
            $idValide = true;
            $identifiantNormalise = (int) $identifiant;
        }

        if (!$idValide) {
            $erreurs['identifiant'] = 'L’identifiant de la réservation n’est pas valide.';
        }

        $statutNormalise = is_string($statut) ? trim($statut) : '';
        if (!in_array($statutNormalise, $this->statutsAutorises, true)) {
            $erreurs['statut'] = $statutNormalise === ''
                ? 'Veuillez choisir un statut.'
                : 'Le statut choisi n’est pas autorisé.';
        }

        return array(
            'valeurs' => array(
                'id' => $identifiantNormalise,
                'statut' => $statutNormalise
            ),
            'erreurs' => $erreurs
        );
    }

    /**
     * Fournit à la vue les options de statut issues de la liste blanche.
     */
    public function obtenirStatutsAutorises()
    {
        return $this->statutsAutorises;
    }
}
