<?php

use function App\services\escape;
use function App\services\translate;

http_response_code(404);
?>
<!DOCTYPE html>
<html lang="fr">

<?php require_once __DIR__ . '/../../components/head.php' ?>

<body>

    <?php require_once __DIR__ . '/../../components/header.php' ?>

    <body>

        <main class="container">

            <div class="error-code">404</div>

            <h1><?= escape(translate('Événement introuvable')) ?></h1>

            <p>
                <?= escape(translate('Désolé, l\'événement que vous recherchez n\'existe pas ou n\'est plus disponible.')) ?>  
            </p>
        </main>

        <?php require_once __DIR__ . '/../../components/footer.php' ?>
    </body>

</html>
