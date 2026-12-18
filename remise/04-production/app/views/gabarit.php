<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= htmlspecialchars($style ?? 'style.css', ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($titre) ?></title>
</head>
<body>
    <header>
        <h1><a href="<?= htmlspecialchars($lienAccueil ?? 'index.php', ENT_QUOTES, 'UTF-8') ?>">Dernière Minute</a></h1>
        <p>Bienvenue sur le site de Dernière Minute.</p>
    </header>
    <main>
        <?= $contenu ?>
    </main>
    <footer>Site réalisé avec PHP, HTML5 et CSS.</footer>
</body>
</html>
