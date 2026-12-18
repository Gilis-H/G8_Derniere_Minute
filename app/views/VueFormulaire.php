<?php
/* La vue reçoit l'état préparé par le contrôleur; elle n'appelle ni service ni modèle. */
?>
<p class="rubrique">Réservation</p>
<h2>Réserver une séance</h2>
<?php if (isset($erreurs['securite'])): ?>
    <p class="erreur" role="alert"><?= htmlspecialchars($erreurs['securite'], ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<?php if ($form_correct): ?>
    <p role="status">La réservation de <?= htmlspecialchars($reservation->getPrenom(), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($reservation->getNom(), ENT_QUOTES, 'UTF-8') ?> pour le scénario « <?= htmlspecialchars($reservation->getScenario(), ENT_QUOTES, 'UTF-8') ?> » est confirmée.</p>

<?php elseif ($etape === 'date'): ?>
    <form action="reservation.php" method="get">
        <fieldset>
            <legend>Choisir une date</legend>
            <div class="champs">
                <input type="hidden" name="etape" value="creneaux">
                <div class="champ">
                    <label for="date">Date de la séance</label>
                    <input id="date" type="date" name="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($erreurs['date'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['date'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
                <div class="champ">
                    <label for="scenario">Scénario</label>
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
                </div>
                <button type="submit">Afficher les disponibilités</button>
            </div>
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
            <div class="champs">
                <input type="hidden" name="etape" value="creneaux">
                <div class="champ">
                    <label for="date">Date de la séance</label>
                    <input id="date" type="date" name="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="champ">
                    <label for="scenario">Scénario</label>
                    <select id="scenario" name="scenario" required>
                        <option value="">Choisir un scénario</option>
                        <?php foreach ($scenarios_autorises as $scenarioAutorise): ?>
                            <option value="<?= htmlspecialchars($scenarioAutorise, ENT_QUOTES, 'UTF-8') ?>"<?= $scenario === $scenarioAutorise ? ' selected' : '' ?>>
                                <?= htmlspecialchars($scenarioAutorise, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">Afficher les disponibilités</button>
            </div>
        </fieldset>
    </form>

<?php elseif ($etape === 'reservation'): ?>
    <form action="reservation.php" method="post" autocomplete="off">
        <fieldset>
            <legend>Compléter la réservation</legend>
            <div class="champs">
                <input type="hidden" name="etape" value="enregistrement">
                <input type="hidden" name="jeton_csrf" value="<?= htmlspecialchars($jeton_csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="scenario" value="<?= htmlspecialchars($scenario, ENT_QUOTES, 'UTF-8') ?>">
                <p>Date de la séance : <?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?></p>
                <p>Scénario : <?= htmlspecialchars($scenario, ENT_QUOTES, 'UTF-8') ?></p>

                <div class="champ large">
                    <label for="creneau">Créneau horaire d'une heure</label>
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
                </div>

                <div class="champ">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" type="text" name="prenom" maxlength="100" value="<?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($erreurs['prenom'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['prenom'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="nom">Nom</label>
                    <input id="nom" type="text" name="nom" maxlength="255" value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($erreurs['nom'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['nom'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="email">Adresse e-mail du compte</label>
                    <input id="email" type="email" name="email" maxlength="254" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($erreurs['email'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['email'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="mot_de_passe">Mot de passe du compte</label>
                    <input id="mot_de_passe" type="password" name="mot_de_passe" minlength="8" maxlength="72" autocomplete="current-password" required>
                    <?php if (isset($erreurs['mot_de_passe'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
                <p class="large">Si tu as déjà un compte, saisis ton mot de passe. Sinon, choisis un mot de passe pour créer ton compte.</p>

                <div class="champ">
                    <label for="nom_equipe">Nom de l’équipe</label>
                    <input id="nom_equipe" type="text" name="nom_equipe" maxlength="100" value="<?= htmlspecialchars($nom_equipe, ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($erreurs['nom_equipe'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['nom_equipe'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="nb_participants">Nombre de participants</label>
                    <input id="nb_participants" type="number" name="nb_participants" min="1" max="4294967295" value="<?= htmlspecialchars((string) $nb_participants, ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($erreurs['nb_participants'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['nb_participants'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>

                <?php if (isset($erreurs['disponibilites'])): ?>
                    <p class="erreur"><?= htmlspecialchars($erreurs['disponibilites'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if (isset($erreurs['enregistrement'])): ?>
                    <p class="erreur" role="alert"><?= htmlspecialchars($erreurs['enregistrement'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <button type="submit">Envoyer la réservation</button>
            </div>
        </fieldset>
    </form>
<?php endif; ?>
