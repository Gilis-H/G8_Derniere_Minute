<?php
/* La vue reçoit l'état préparé par le contrôleur; elle n'appelle ni service ni modèle. */
?>
<?php if ($form_correct): ?>
    <p role="status">La réservation de <?= htmlspecialchars($reservation->getPrenom(), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($reservation->getNom(), ENT_QUOTES, 'UTF-8') ?> pour le scénario « <?= htmlspecialchars($reservation->getScenario(), ENT_QUOTES, 'UTF-8') ?> » est confirmée.</p>

<?php elseif ($etape === 'date'): ?>
    <form action="reservation.php" method="get">
        <fieldset>
            <legend>Choisir une date</legend>
            <input type="hidden" name="etape" value="creneaux">
            <label for="date">Date de la séance:</label>
            <input id="date" type="date" name="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>" required>
            <?php if (isset($erreurs['date'])): ?>
                <p class="erreur"><?= htmlspecialchars($erreurs['date'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <label for="scenario">Scénario:</label>
            <select id="scenario" name="scenario" required>
                <option value="">Choisir un scénario</option>
                <?php foreach ($scenarios_autorises as $scenarioAutorise): ?>
                    <option value="<?= htmlspecialchars($scenarioAutorise, ENT_QUOTES, 'UTF-8') ?>"<?= $scenario === $scenarioAutorise ? ' selected' : '' ?>>
                        <?= htmlspecialchars($scenarioAutorise, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['scenario'])): ?>
                <p class="erreur"><?= htmlspecialchars($erreurs['scenario'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <button type="submit">Afficher les disponibilités</button>
        </fieldset>
    </form>

<?php elseif ($etape === 'creneaux'): ?>
    <p>Date choisie : <?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?></p>
    <p>Scénario choisi : <?= htmlspecialchars($scenario, ENT_QUOTES, 'UTF-8') ?></p>

    <?php if ($message_disponibilites !== ''): ?>
        <p role="status"><?= htmlspecialchars($message_disponibilites, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif (empty($creneaux_disponibles)): ?>
        <p role="status">Aucun créneau disponible à cette date.</p>
    <?php endif; ?>

    <form action="reservation.php" method="get">
        <fieldset>
            <legend>Choisir une autre date</legend>
            <input type="hidden" name="etape" value="creneaux">
            <label for="date">Date de la séance:</label>
            <input id="date" type="date" name="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>" required>
            <label for="scenario">Scénario:</label>
            <select id="scenario" name="scenario" required>
                <option value="">Choisir un scénario</option>
                <?php foreach ($scenarios_autorises as $scenarioAutorise): ?>
                    <option value="<?= htmlspecialchars($scenarioAutorise, ENT_QUOTES, 'UTF-8') ?>"<?= $scenario === $scenarioAutorise ? ' selected' : '' ?>>
                        <?= htmlspecialchars($scenarioAutorise, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Afficher les disponibilités</button>
        </fieldset>
    </form>

<?php elseif ($etape === 'reservation'): ?>
    <form action="reservation.php" method="post" autocomplete="off">
        <fieldset>
            <legend>Compléter la réservation</legend>
            <input type="hidden" name="etape" value="enregistrement">
            <input type="hidden" name="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="scenario" value="<?= htmlspecialchars($scenario, ENT_QUOTES, 'UTF-8') ?>">
            <p>Date de la séance : <?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?></p>
            <p>Scénario : <?= htmlspecialchars($scenario, ENT_QUOTES, 'UTF-8') ?></p>

            <label for="creneau">Créneau horaire d'une heure :</label>
            <select id="creneau" name="creneau" required>
                <option value="">Choisir un créneau</option>
                <?php foreach ($creneaux_disponibles as $creneauDisponible): ?>
                    <option value="<?= htmlspecialchars($creneauDisponible, ENT_QUOTES, 'UTF-8') ?>"<?= $creneau === $creneauDisponible ? ' selected' : '' ?>>
                        <?= htmlspecialchars($creneauDisponible, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['creneau'])): ?>
                <p class="erreur"><?= htmlspecialchars($erreurs['creneau'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <label for="prenom">Prénom:</label>
            <input id="prenom" type="text" name="prenom" value="<?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?>" required>
            <?php if (isset($erreurs['prenom'])): ?>
                <p class="erreur"><?= htmlspecialchars($erreurs['prenom'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <label for="nom">Nom:</label>
            <input id="nom" type="text" name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>" required>
            <?php if (isset($erreurs['nom'])): ?>
                <p class="erreur"><?= htmlspecialchars($erreurs['nom'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <label for="email">Adresse e-mail:</label>
            <input id="email" type="text" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
            <?php if (isset($erreurs['email'])): ?>
                <p class="erreur"><?= htmlspecialchars($erreurs['email'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if (isset($erreurs['disponibilites'])): ?>
                <p class="erreur"><?= htmlspecialchars($erreurs['disponibilites'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <button type="submit">Envoyer la réservation</button>
        </fieldset>
    </form>
<?php endif; ?>
