<?php
$libellesStatuts = array(
    'validee' => 'Validée',
    'refusee' => 'Refusée',
    'en_attente' => 'En attente',
    'terminee' => 'Terminée',
    'annulee' => 'Annulée'
);
?>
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
    <table>
        <caption>Réservations à venir</caption>
        <thead>
            <tr>
                <th scope="col">Identifiant</th>
                <th scope="col">Nom</th>
                <th scope="col">Prénom</th>
                <th scope="col">E-mail</th>
                <th scope="col">Date</th>
                <th scope="col">Créneau</th>
                <th scope="col">Scénario</th>
                <th scope="col">Équipe</th>
                <th scope="col">Participants</th>
                <th scope="col">Statut actuel</th>
                <th scope="col">Modifier le statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= htmlspecialchars((string) $reservation->getId(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($reservation->getNom(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($reservation->getPrenom(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($reservation->getEmail(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($reservation->getDate(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($reservation->getCreneau(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($reservation->getScenario(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($reservation->getNomEquipe(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) $reservation->getNombreParticipants(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($libellesStatuts[$reservation->getStatut()], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form action="accueil.php" method="post">
                            <input type="hidden" name="etape" value="modifier_statut">
                            <input type="hidden" name="jeton_csrf" value="<?= htmlspecialchars($jeton_csrf, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= htmlspecialchars((string) $reservation->getId(), ENT_QUOTES, 'UTF-8') ?>">
                            <label for="statut-<?= htmlspecialchars((string) $reservation->getId(), ENT_QUOTES, 'UTF-8') ?>">
                                Nouveau statut
                            </label>
                            <select
                                id="statut-<?= htmlspecialchars((string) $reservation->getId(), ENT_QUOTES, 'UTF-8') ?>"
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
<?php endif; ?>
