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
<?php if (!$lignes): ?><p>Aucune réservation pour le moment.</p><?php endif; ?>
<?php foreach ($lignes as $ligne): ?>
    <section>
        <div>
            <p class="rubrique"><?= $echapper(date('d/m/Y', strtotime($ligne['date_jeu']))) ?> à <?= $echapper(substr($ligne['heure_debut'], 0, 5)) ?></p>
            <h3><?= $echapper($ligne['scenario']) ?></h3>
            <p><?= $echapper($ligne['nom_equipe']) ?> · <?= (int)$ligne['nb_participants'] ?> participant(s)</p>
        </div>
        <strong class="statut-client"><?= $echapper($ligne['statut']) ?></strong>
    </section>
<?php endforeach; ?>
<?php endif; ?>
