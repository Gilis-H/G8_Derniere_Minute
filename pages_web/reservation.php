<?php $titre = 'reservation'
ob_start(); ?>

<?php

// securite du questionnaire
if ( isset($_POST['enregistrement']) ) {
	//securite prenom
	if ( !empty($_POST['prenom']) ) $prenom = strip_tags(trim($_POST['prenom'])) ;
	else $erreurs['prenom'] = true;
    //Le nom : un champ obligatoire
	if ( !empty($_POST['nom']) ) $nom = strip_tags(trim($_POST['nom'])) ;
	else $erreurs['nom'] = true;
    //Le nom : un champ obligatoire
    $regex_mail = '/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/';
	if ( !empty($_POST['email']) ) {
        if (preg_match($regex_mail, $_POST['email'])){
            $email = strip_tags(trim($_POST['email'])) ;
        }
    } else $erreurs['nom'] = true;

    //s'il n'y a aucune erreur...
	if (empty($erreurs)) { 
		$form_correct = True;
	}
}
?>
<!-- <!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>reservation</title>
</head>
<body>
    <p>test -->
    

    <form action="reservation.php" method="post" autocomplete="none">
        <fieldset>
            <legend>réservation</legend>
            Prénom:
            <input type="text" name="prenom" value="<?php if (isset($prenom)) echo $prenom; ?>" required>
            Nom:
            <input type="text" name="nom" value="<?php if (isset($nom)) echo $nom; ?>" required>
            Adresse e-mail:
            <input type="text" name="email" value="<?php if (isset($email)) echo $email; ?>" required>
            Date de la séance:
            <input type="date" name="date" required>
            Créneau horaire d'1 heure (parmis les heures disponnibles):
            <select name="creneau">
                <?php

                ?>
            </select>
            <input type="submit" name="enregistrement" value="Envoyer">

        </fieldset>
    </form>
    <?php
	//Affichage des résultats du formulaire
	if ( !empty($form_correct) ) {
		echo "<p>Bonjour $nom,";
		echo "vous êtes né en $prenom et";
		echo "votre fruit préféré est : $email</p>";
		
	}
	?>

<?php $contenu = ob_get_clean(); ?>
<!-- </body>
</html> -->