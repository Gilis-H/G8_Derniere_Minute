<p class="rubrique">Intranet / Responsable d’équipe</p>
<h2>Mes séances</h2>
<?php if ($demo): ?><p class="notice">Démo locale · <a href="preparation.php">Retour à la préparation</a></p><?php endif ?>
<?php if ($erreur): ?>
    <p role="alert"><?= texte($erreur) ?></p>
<?php elseif (!$fiche['seances']): ?>
    <p>Aucune séance prévue.</p>
<?php else: ?>
    <?php foreach ($fiche['seances'] as $s):
        $m = $fiche['mallettes'][$s['id_mallette']] ?? null; ?>
        <article>
            <h3><?= texte($fiche['scenarios'][$s['id_scenario']]) ?> · <?= texte($s['nom_equipe']) ?></h3>
            <p><?= texte($s['date_jeu']) ?> · <?= texte(substr($s['heure_debut'], 0, 5)) ?></p>
            <?php if (!$m): ?>
                <p>En attente de préparation</p>
            <?php elseif (!$m->valide()): ?>
                <p role="alert">Mallette nº <?= $m->id ?> invalide · Ne pas utiliser.</p>
            <?php else: ?>
                <p role="status">Mallette nº <?= $m->id ?> · Affectation confirmée par le préparateur</p>
                <?php foreach ($m->accessoires as $a): ?>
                    <p><?= texte($a->nom) ?> × <?= $a->quantite ?></p>
                <?php endforeach ?>
                <?php foreach ($m->enigmes as $e): ?>
                    <details><summary>Fiche d’aide · <?= texte($e['nom_enigme']) ?></summary>
                        <p><?= texte($e['consigne']) ?></p><strong><?= texte($e['solution']) ?></strong>
                    </details>
                <?php endforeach ?>
            <?php endif ?>
        </article>
    <?php endforeach ?>
<?php endif ?>
