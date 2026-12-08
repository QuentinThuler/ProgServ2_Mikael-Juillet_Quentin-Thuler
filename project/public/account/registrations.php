<?php

use App\event\EventRequests;
use App\participant\ParticipantRequests;
use App\registration\RegistrationController;
use App\registration\RegistrationRequests;

require_once __DIR__ . '/../../src/init.php';

use function App\services\escape;
use function App\services\translate;

$errors = [];
$pageTitle = escape(translate('Mes inscriptions'));

try {
    $registrationController = new RegistrationController(new RegistrationRequests($pdo), new EventRequests($pdo), new ParticipantRequests($pdo));
    $events = $registrationController->show($_SESSION['email'] ?? '');
} catch (InvalidArgumentException | RuntimeException $e) {
    $errors[] = $e->getMessage();
} catch (Throwable $e) {
    error_log('Event registration error: ' . $e->getMessage());
    $errors[] = 'Une erreur interne est survenue. Veuillez réessayer.';
}
?>

<!DOCTYPE html>
<html lang="fr">

<?php require_once __DIR__ . '/../../components/head.php' ?>

<body>
    <main>
        <?php require_once __DIR__ . '/../../components/header.php' ?>

        <?php foreach ($errors as $error): ?>
            <p class="error">
                <?= escape(translate($error)) ?>
            </p>
        <?php endforeach; ?>

        <section class="user-registrations">
            <h1><?= escape(translate('Mes inscriptions')) ?></h1>
            <?php if (!empty($events)): ?>
                <ul>
                    <?php foreach ($events as $event): ?>
                        <li>
                            <a href="/events/view.php?id=<?= escape($event->getId()) ?>">
                                <?= escape($event->getTitle()) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p><?= escape(translate('Aucun évènement à venir pour le moment.')) ?></p>
            <?php endif; ?>
        </section>

    </main>
    <?php require_once __DIR__ . '/../../components/footer.php' ?>
</body>

</html>
