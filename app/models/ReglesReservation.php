<?php
require_once __DIR__ . '/ReservationValidator.php';

final class ReglesReservation
{
    public const HEURES = ['14:00','15:00','16:00','17:00','18:00','19:00','20:00'];

    public static function droits(array $r, int $maintenant): array
    {
        $debut = new DateTimeImmutable($r['date_jeu'].' '.$r['heure_debut'], new DateTimeZone('Europe/Brussels'));
        $reste = $debut->getTimestamp() - $maintenant;
        $active = in_array($r['statut'], ['en_attente', 'validee'], true) && $reste > 0;
        return [
            'avenir' => $active,
            'modifier' => $active && $r['statut'] === 'en_attente',
            'annuler' => $active && $reste >= 86400,
        ];
    }

    public static function valider(array $donnees): array
    {
        $validateur = new ReservationValidator();
        foreach (['date','scenario','creneau','nom_equipe','nb_participants'] as $champ) {
            if (!is_string($donnees[$champ] ?? null)) {
                throw new DomainException('Formulaire incomplet.');
            }
        }
        $date = $validateur->validerDate($donnees['date']);
        $nom = trim($donnees['nom_equipe']);
        $nombre = filter_var($donnees['nb_participants'], FILTER_VALIDATE_INT);
        if ($date['erreur'] !== null || !in_array($donnees['scenario'], $validateur->obtenirScenariosAutorises(), true)
            || !in_array($donnees['creneau'], self::HEURES, true)
            || !preg_match('/^.{1,100}$/uD', $nom) || $nombre < 1 || $nombre > 4294967295) {
            throw new DomainException('Vérifiez les informations de la séance et de l’équipe.');
        }
        $debut = new DateTimeImmutable($date['valeur'].' '.$donnees['creneau'], new DateTimeZone('Europe/Brussels'));
        if ($debut->getTimestamp() <= time()) {
            throw new DomainException('Choisissez un créneau à venir.');
        }
        return [$date['valeur'], $donnees['scenario'], $donnees['creneau'], $nom, $nombre];
    }
}
