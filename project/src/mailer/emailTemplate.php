<?php

use function App\services\escape;
use function App\services\translate;

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Vérification du compte</title>
</head>

<body>
    <h1><?= escape(translate('Bonjour')) ?> <?= escape($to) ?> !</h1>

    <p><?= escape(translate('Voici votre code de vérification :')) ?></p>

    <h2><?= escape($code) ?></h2>

    <p><?= escape(translate('Ce code vous permettra de vérifier votre adresse email.')) ?>
    <p>
        <a href="https://heig-progserv.mikaeljuillet.ch/account/validation.php">https://heig-progserv.mikaeljuillet.ch/account/validation.php</a>
    <p><?= escape(translate('Merci de ne pas répondre à cet email.')) ?></p>
</body>

</html>
