<p class="rubrique">Intranet / Préparation</p>
<?php if ($demo): ?>
    <p class="notice">Démo locale · Données fictives en session · <a href="responsable.php">Vue du responsable</a></p>
<?php endif ?>
<?php if ($erreur): ?>
    <p role="alert"><?= texte($erreur) ?></p>
    <a href="preparation.php">Retour aux séances</a>
    <?php return; ?>
<?php endif ?>
<?php if ($message): ?><p role="status"><?= texte($message) ?></p><?php endif ?>
<?php if ($fiche['page'] !== 'seances'): ?><a href="preparation.php">← Toutes les séances</a><?php endif ?>
<?php if ($fiche['page'] === 'seances'): ?>
    <h2>Séances à préparer</h2>
    <nav>
        <a class="action" href="?page=creation">Créer une mallette</a>
        <a class="action secondaire" href="?page=inventaire">Inventaire complet</a>
    </nav>
    <?php if (!$fiche['seances']): ?><p>Aucune séance validée à préparer.</p><?php else: ?>
    <p>Choisis « Sans mallette » pour libérer une mallette. Confirme les changements pour les transmettre aux responsables.</p>
    <template id="catalogue">
        <select>
        <?php foreach ($fiche['mallettes'] as $m): ?>
            <?php if ($m->valide()): ?>
                <option value="<?= $m->id ?>">Mallette nº <?= $m->id ?> · <?= texte($fiche['scenarios'][$m->scenario]) ?></option>
            <?php endif ?>
        <?php endforeach ?>
        </select>
    </template>
    <form method="post" id="planning" data-duree="<?= PreparationService::DUREE_SECONDES ?>">
    <input type="hidden" name="jeton" value="<?= $jeton ?>">
    <input type="hidden" name="action" value="confirmer">
    <?php foreach ($fiche['seances'] as $s):
        $id = (int)$s['id_seance'];
        $actuelle = (int)$s['id_mallette']; ?>
        <section>
            <div>
                <small><?= texte(date('d/m/Y', strtotime($s['date_jeu']))) ?> · <?= texte(substr($s['heure_debut'], 0, 5)) ?></small>
                <h3><?= texte($fiche['scenarios'][$s['id_scenario']]) ?></h3>
                <p>Séance nº <?= $id ?> · <?= texte($s['nom_equipe']) ?></p>
                <div data-enregistre>
                <?php if ($actuelle): ?>
                    <a href="?page=inspection&amp;id=<?= $actuelle ?>">Inspecter la mallette nº <?= $actuelle ?></a>
                    <?php if (isset($s['options'][$actuelle])): ?><strong> · Confirmée</strong>
                    <?php else: ?><p role="alert">Mallette invalide pour cette séance</p><?php endif ?>
                <?php else: ?><p>À affecter</p><?php endif ?>
                </div>
                <small data-modification hidden>Modification à confirmer</small>
            </div>
            <div class="choix">
                <input type="hidden" name="planning[<?= $id ?>][ancienne]" value="<?= $actuelle ?>">
                <select aria-label="Mallette pour la séance <?= $id ?>" name="planning[<?= $id ?>][nouvelle]"
                        data-debut="<?= strtotime($s['date_jeu'].' '.$s['heure_debut']) ?>" data-initial="<?= $actuelle ?>">
                    <option value="0">Sans mallette</option>
                    <?php if ($actuelle && !isset($s['options'][$actuelle])): ?>
                        <option selected data-invalide value="<?= $actuelle ?>">Nº <?= $actuelle ?> · Invalide</option>
                    <?php endif ?>
                    <?php foreach ($s['options'] as $m): ?>
                        <option value="<?= $m->id ?>" <?= $actuelle === $m->id ? 'selected' : '' ?>>Mallette nº <?= $m->id ?> · <?= texte($fiche['scenarios'][$m->scenario]) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </section>
    <?php endforeach ?>
        <div class="choix">
            <button type="submit">Confirmer les changements</button>
            <a href="preparation.php">Recharger le planning</a>
            <span aria-live="polite"></span>
        </div>
    </form>
    <script defer src="js/planning.js"></script>
    <?php endif ?>
    <h3>Mallettes existantes</h3>
    <?php foreach ($fiche['mallettes'] as $m): ?>
        <p><a href="?page=inspection&amp;id=<?= $m->id ?>">Inspecter la nº <?= $m->id ?></a>
        · <?= texte($fiche['scenarios'][$m->scenario]) ?> · <?= $m->valide() ? 'Conforme' : 'Invalide' ?></p>
    <?php endforeach ?>
<?php elseif ($fiche['page'] === 'creation'): ?>
    <h2>Créer une mallette</h2>
    <form method="post">
        <input type="hidden" name="jeton" value="<?= $jeton ?>">
        <input type="hidden" name="action" value="creer">
        <label>Thème <select name="scenario" required><option value="">Choisir un thème</option>
            <?php foreach ($fiche['scenarios'] as $id => $nom): ?><option value="<?= $id ?>"><?= texte($nom) ?></option><?php endforeach ?>
        </select></label>
        <h3>Énigmes disponibles</h3>
        <p>Choisis au moins une énigme. Un exemplaire conforme de chaque accessoire requis sera ajouté.</p>
        <?php foreach ($fiche['kits'] as $id => $articles): ?>
            <label class="carte"><input type="checkbox" name="enigmes[]" value="<?= $id ?>">
                <strong><?= texte($fiche['enigmes'][$id]['nom_enigme']) ?></strong>
                <br><?= texte(implode(', ', array_map(fn($a) => $a->nom.' × 1', $articles))) ?>
            </label>
        <?php endforeach ?>
        <?php if (!$fiche['kits']): ?><p class="notice">Aucune énigme équipée et disponible. <a href="?page=inventaire">Vérifier le stock</a></p><?php endif ?>
        <h3>Accessoires indépendants disponibles</h3>
        <?php foreach ($fiche['articles'] as $a): ?>
            <?php if ($a->enigme === null && $a->disponible()): ?>
                <label class="carte"><input type="checkbox" name="extras[]" value="<?= $a->id ?>"> <?= texte($a->nom) ?> × 1
                    <small> · Réf. <?= $a->id ?> · Stock disponible sur cette ligne : <?= $a->quantite ?></small></label>
            <?php endif ?>
        <?php endforeach ?>
        <button <?= !$fiche['kits'] ? 'disabled' : '' ?>>Créer la mallette</button>
    </form>
<?php else: ?>
    <?php $m = $fiche['mallette'] ?? null; ?>
    <h2><?= $m ? 'Mallette nº '.$m->id : 'Inventaire complet' ?></h2>
    <?php if ($m): ?>
        <p class="notice"><?= texte($fiche['scenarios'][$m->scenario]) ?> · <?= $m->valide() ? 'Conforme' : 'Invalide pour la séance' ?></p>
    <?php endif ?>
    <h3>Énigmes</h3>
    <?php foreach (($m ? $m->enigmes : $fiche['enigmes']) as $id => $e): ?>
        <p><?= texte($e['nom_enigme']) ?> · <?= $e['id_mallette'] ? 'Mallette nº '.(int)$e['id_mallette'] : (isset($fiche['kits'][$id]) ? 'Disponible' : 'Matériel à vérifier') ?></p>
    <?php endforeach ?>
    <h3>Accessoires</h3>
    <p>Chaque contrôle concerne un seul exemplaire. Les autres conservent leur état.</p>
    <?php foreach (($m ? $m->accessoires : $fiche['articles']) as $a): ?>
        <section>
            <div>
                <strong><?= texte($a->nom) ?> × <?= $a->quantite ?></strong> · Réf. <?= $a->id ?>
                <p><?= texte($fiche['enigmes'][$a->enigme]['nom_enigme'] ?? 'Sans énigme') ?>
                    · <?= $a->mallette ? 'Mallette nº '.$a->mallette : 'En stock' ?></p>
                <small><?= $a->operationnel ? 'Conforme' : 'Non conforme' ?></small>
            </div>
            <form method="post">
                <input type="hidden" name="jeton" value="<?= $jeton ?>">
                <input type="hidden" name="action" value="controler">
                <input type="hidden" name="article" value="<?= $a->id ?>">
                <?php if ($m): ?><input type="hidden" name="retour" value="<?= $m->id ?>"><?php endif ?>
                <button class="<?= $a->operationnel ? 'defaut' : '' ?>" name="etat" value="<?= $a->operationnel ? '0' : '1' ?>">
                    <?= $a->operationnel ? 'Signaler un défaut' : 'Déclarer conforme' ?>
                </button>
            </form>
        </section>
    <?php endforeach ?>
    <?php if ($m): ?>
        <article>
            <h3>Supprimer la mallette nº <?= $m->id ?></h3>
            <?php if ($fiche['utilisee']): ?>
                <p>Suppression bloquée car une séance référence cette mallette.</p>
            <?php else: ?>
                <p>Les énigmes et accessoires retourneront en stock. Les défauts signalés seront conservés.</p>
                <form method="post">
                    <input type="hidden" name="jeton" value="<?= $jeton ?>">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="mallette" value="<?= $m->id ?>">
                    <label class="carte"><input type="checkbox" name="accord" value="oui" required>
                        Je confirme la suppression de cette mallette.</label>
                    <button class="defaut">Supprimer la mallette</button>
                </form>
            <?php endif ?>
        </article>
    <?php endif ?>
<?php endif ?>
