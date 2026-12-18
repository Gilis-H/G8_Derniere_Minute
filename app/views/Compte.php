<?php $echapper = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>
<nav class="compte" aria-label="Espace client">
    <a href="reservation.php" <?= !$historique ? 'aria-current="page"' : '' ?>>Nouvelle réservation</a>
    <a id="mes" href="reservation.php?mes=1" <?= $historique ? 'aria-current="page"' : '' ?>>Mes réservations</a>
    <?php if (isset($_SESSION['client'])): ?>
        <form method="post" action="reservation.php">
            <input type="hidden" name="jeton_compte" value="<?= $jeton_csrf ?>">
            <button class="secondaire" name="compte" value="sortir">Se déconnecter</button>
        </form>
    <?php endif; ?>
</nav>
<?php if (!isset($_SESSION['client'])): ?>
<dialog id="connexion" aria-labelledby="titre-compte" <?= $ouvrir ? 'open' : '' ?>>
    <a href="reservation.php" id="fermer" aria-label="Fermer">×</a>
    <p class="rubrique">Espace client</p>
    <h2 id="titre-compte">Mes réservations</h2>
    <p>Utilisez les identifiants de votre première réservation.</p>
    <?php if ($erreurCompte): ?><p role="alert"><?= $echapper($erreurCompte) ?></p><?php endif; ?>
    <form method="post" action="reservation.php">
        <input type="hidden" name="jeton_compte" value="<?= $jeton_csrf ?>">
        <div class="champ"><label for="mail-client">Adresse e-mail</label>
        <input type="email" name="email" id="mail-client" autocomplete="username" required autofocus></div>
        <div class="champ"><label for="mdp-client">Mot de passe</label>
        <input type="password" name="mot_de_passe" id="mdp-client" autocomplete="current-password" required></div>
        <button name="compte" value="entrer">Se connecter</button>
    </form>
</dialog>
<script src="js/compte.js" defer></script>
<?php elseif ($historique): ?>
<h2>Mes réservations</h2>
<nav class="compte" aria-label="Filtrer les réservations">
    <a href="?mes=1" <?= !$archives ? 'aria-current="page"' : '' ?>>À venir</a>
    <a href="?mes=historique" <?= $archives ? 'aria-current="page"' : '' ?>>Historique</a>
</nav>
<?php if ($confirmation): ?><p role="status"><?= $echapper($confirmation) ?></p><?php endif; ?>
<?php if ($erreurAction): ?><p role="alert"><?= $echapper($erreurAction) ?></p><?php endif; ?>
<?php if (!$lignes): ?><p><?= $archives ? 'Votre historique est vide.' : 'Aucune réservation à venir.' ?></p><?php endif; ?>
<?php foreach ($lignes as $ligne):
    $heure = substr($ligne['heure_debut'], 0, 5);
    $statut = match ($ligne['statut']) {
        'en_attente' => 'En attente', 'validee' => 'Validée', 'terminee' => 'Terminée',
        'annulee' => 'Annulée', 'refusee' => 'Refusée', default => $ligne['statut']
    };
?>
<article class="resa-client">
    <div class="entete-resa">
        <p class="rubrique"><?= $echapper(date('d/m/Y', strtotime($ligne['date_jeu']))) ?> à <?= $echapper($heure) ?></p>
        <strong class="statut-client"><?= $echapper($statut) ?></strong>
    </div>
    <h3><?= $echapper(ucfirst($ligne['scenario'])) ?></h3>
    <p><?= $echapper($ligne['nom_equipe']) ?> · <?= (int)$ligne['nb_participants'] ?> participant(s)</p>
    <?php if ($ligne['modifier']): ?>
    <details>
        <summary>Modifier la réservation</summary>
        <form class="champs" method="post" action="reservation.php">
            <input type="hidden" name="jeton_compte" value="<?= $jeton_csrf ?>">
            <input type="hidden" name="reservation" value="<?= (int)$ligne['id_reservation'] ?>">
            <label class="champ">Scénario
                <select name="scenario" required>
                <?php foreach ($scenarios_autorises as $option): ?>
                    <option value="<?= $echapper($option) ?>" <?= $option === $ligne['scenario'] ? 'selected' : '' ?>><?= $echapper(ucfirst($option)) ?></option>
                <?php endforeach; ?>
                </select>
            </label>
            <label class="champ">Date
                <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= $echapper($ligne['date_jeu']) ?>" required>
            </label>
            <label class="champ">Heure
                <select name="creneau" required>
                <?php foreach (ReglesReservation::HEURES as $option): ?>
                    <option <?= $option === $heure ? 'selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
                </select>
            </label>
            <label class="champ">Nombre de participants
                <input type="number" name="nb_participants" min="1" value="<?= (int)$ligne['nb_participants'] ?>" required>
            </label>
            <label class="champ large">Nom de l’équipe
                <input name="nom_equipe" maxlength="100" value="<?= $echapper($ligne['nom_equipe']) ?>" required>
                <small>Ce nom sera affiché sur toutes vos réservations, y compris les anciennes.</small>
            </label>
            <button name="compte" value="modifier">Enregistrer les modifications</button>
        </form>
    </details>
    <?php endif; ?>
    <?php if ($ligne['annuler']): ?>
    <details>
        <summary>Annuler la réservation</summary>
        <form method="post" action="reservation.php">
            <input type="hidden" name="jeton_compte" value="<?= $jeton_csrf ?>">
            <input type="hidden" name="reservation" value="<?= (int)$ligne['id_reservation'] ?>">
            <p>Cette action est définitive. La réservation restera visible dans votre historique.</p>
            <button class="defaut" name="compte" value="annuler">Confirmer l’annulation</button>
        </form>
    </details>
    <?php elseif ($ligne['avenir']): ?>
        <p class="notice">Annulation indisponible à moins de 24 h de la séance.</p>
    <?php endif; ?>
</article>
<?php endforeach; ?>
<?php endif; ?>
