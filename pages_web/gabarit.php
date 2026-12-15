<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="style.css">
    <title><?= htmlspecialchars($titre) ?></title>
</head>
<body>
    <header>
        <h1><a href="index.php">Dernière Minute</a></h1>
        <p>Bienvenue sur le site de Dernière Minute.</p>
    </header>
    <main>
        <?= $contenu ?>
    </main>
    <footer>Site réalisé avec PHP, HTML5 et CSS.</footer>
</body>
</html>