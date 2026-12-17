<?php
$libellesStatuts = array(
    'validee' => 'Validée',
    'refusee' => 'Refusée',
    'en_attente' => 'En attente',
    'terminee' => 'Terminée',
    'annulee' => 'Annulée'
);
?>
<p class="rubrique">Intranet / Accueil</p>
<h2><?= $afficher_resultat ? 'Suivi de la réservation' : 'Réservations à venir' ?></h2>
<?php if ($afficher_resultat): ?>
    <?php if ($message !== '' && $reservation_modifiee !== null): ?>
        <p role="status">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            Réservation #<?= htmlspecialchars((string) $reservation_modifiee->getId(), ENT_QUOTES, 'UTF-8') ?> :
            <?= htmlspecialchars($libellesStatuts[$reservation_modifiee->getStatut()], ENT_QUOTES, 'UTF-8') ?>.
        </p>
    <?php endif; ?>

    <?php foreach ($erreurs as $erreur): ?>
        <p class="erreur" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
    <p><a href="accueil.php">Retour aux réservations</a></p>

<?php elseif ($message !== ''): ?>
    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

<?php elseif ($afficher_liste && empty($reservations)): ?>
    <p role="status">Aucune réservation à venir à afficher.</p>

<?php elseif ($afficher_liste): ?>
    <div class="suivi">
        <table aria-label="Réservations à venir">
            <thead>
                <tr>
                    <th scope="col">Nº</th>
                    <th scope="col">Séance</th>
                    <th scope="col">Équipe et scénario</th>
                    <th scope="col">Contact</th>
                    <th scope="col">Participants</th>
                    <th scope="col">Statut actuel</th>
                    <th scope="col">Modifier le statut</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <?php $id = (int) $reservation->getId(); ?>
                <tr>
                    <th scope="row"><?= $id ?></th>
                    <td>
                        <strong><?= htmlspecialchars($reservation->getDate(), ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($reservation->getCreneau(), ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($reservation->getNomEquipe(), ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($reservation->getScenario(), ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td>
                        <?= htmlspecialchars($reservation->getPrenom(), ENT_QUOTES, 'UTF-8') ?>
                        <?= htmlspecialchars($reservation->getNom(), ENT_QUOTES, 'UTF-8') ?>
                        <small><?= htmlspecialchars($reservation->getEmail(), ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td><?= (int) $reservation->getNombreParticipants() ?></td>
                    <td><span class="statut <?= htmlspecialchars($reservation->getStatut(), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libellesStatuts[$reservation->getStatut()], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td>
                        <form action="accueil.php" method="post">
                            <input type="hidden" name="etape" value="modifier_statut">
                            <input type="hidden" name="jeton_csrf" value="<?= htmlspecialchars($jeton_csrf, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <select
                                aria-label="Nouveau statut de la réservation nº <?= $id ?>"
                                id="statut-<?= $id ?>"
                                name="statut"
                                required
                            >
                                <?php foreach ($statuts_autorises as $statutAutorise): ?>
                                    <option
                                        value="<?= htmlspecialchars($statutAutorise, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $reservation->getStatut() === $statutAutorise ? 'selected' : '' ?>
                                    ><?= htmlspecialchars($libellesStatuts[$statutAutorise], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Enregistrer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
