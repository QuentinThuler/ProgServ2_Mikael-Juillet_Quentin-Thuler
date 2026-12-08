<?php
require_once __DIR__ . '/../src/init.php';

use App\event\EventRequests;
use App\event\EventController;
use function App\services\escape;
use function App\services\translate;

$eventRequests = new EventRequests($pdo);
$eventController = new EventController($eventRequests);

$pageTitle = "Accueil";

try {
    $events = $eventController->upcoming();
} catch (InvalidArgumentException $e) {
    $errors[] = $e->getMessage();
} catch (Throwable $e) {
    error_log('Event registration error: ' . $e->getMessage());
    $errors[] = 'Une erreur interne est survenue. Veuillez réessayer.';
}

?>

<!DOCTYPE html>
<html lang="fr">

<?php require_once __DIR__ . '/../components/head.php' ?>

<body id="top">
    <main>
        <?php require_once __DIR__ . '/../components/header.php' ?>

        <h1><?= escape(translate('L\'association')) ?></h1>

        <p><?= escape(translate('Cette association, basée à Yverdon-les-Bains, vise à faire la promotion de la photographie auprès de jeunes étudiants.')) ?></p>

        <?php if (!empty($errors)): ?>

            <?php foreach ($errors as $error): ?>
                <p class="error">
                    <?= escape(translate($error)) ?>
                </p>
            <?php endforeach; ?>

        <?php else: ?>

            <h2><?= escape(translate('Évènements à venir')) ?></h2>

            <?php if (empty($events)): ?>
                <p><?= escape(translate('Aucun évènement à venir pour le moment.')) ?></p>
            <?php else: ?>
                <ul id="events-list">
                    <?php foreach ($events as $index => $event): ?>
                        <li <?= $index >= 8 ? 'hidden' : '' ?>>
                            <article class="event-card">
                                <h3><?= escape($event->getTitle()) ?> - <?= escape($event->getCity()) ?></h3>
                                <p><?= escape($event->getDateTime()->format('d.m.Y - H:i')) ?></p>
                                <p><?= escape($event->getTagline()) ?></p>
                                <a href="./events/view.php?id=<?= (int) $event->getId() ?>"><?= escape(translate('Détails de l\'évènement')) ?></a>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (count($events) > 8): ?>
                    <button type="button" id="load-more-btn"><?= escape(translate('Afficher plus')) ?></button>
                <?php endif; ?>
            <?php endif; ?>

            <p>
                <a href="#top" id="back-to-top-btn"><?= escape(translate('Haut de la page')) ?></a>
            </p>

        <?php endif; ?>
    </main>

    <?php require_once __DIR__ . '/../components/footer.php' ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const loadMoreBtn = document.getElementById('load-more-btn');
            const batchSize = 8;

            if (loadMoreBtn) {
                loadMoreBtn.addEventListener('click', () => {
                    const hiddenItems = document.querySelectorAll('#events-list > li[hidden]');

                    for (let i = 0; i < batchSize && i < hiddenItems.length; i++) {
                        hiddenItems[i].removeAttribute('hidden');
                    }

                    if (document.querySelectorAll('#events-list > li[hidden]').length === 0) {
                        loadMoreBtn.style.display = 'none';
                    }
                });
            }
        });
    </script>
</body>

</html>
