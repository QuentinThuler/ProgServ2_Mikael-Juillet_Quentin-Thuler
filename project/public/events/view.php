<?php
require_once __DIR__ . '/../../src/init.php';

use App\event\EventRequests;
use App\event\EventController;
use App\participant\ParticipantRequests;
use App\pendingVerifications\PendingVerificationController;
use App\pendingVerifications\PendingVerificationRequests;
use App\registration\RegistrationController;
use App\registration\RegistrationRequests;

use function App\services\escape;
use function App\services\normalizePositiveInt;
use function App\services\translate;
use function App\services\verifyCsrfToken;

$eventRequests = new EventRequests($pdo);
$eventController = new EventController($eventRequests);
$registrationController = new RegistrationController(new RegistrationRequests($pdo), $eventRequests, new ParticipantRequests($pdo));

// Address exemple : http://localhost:8080/events/view.php?id=1 
$eventId = normalizePositiveInt($_GET['id']);

// No events have taken place 
if (!$eventId) {
    http_response_code(400);
    require __DIR__ . '/../errors/400.php';
    exit;
}

// Get event
try {
    $event = $eventController->show($eventId);
} catch (Throwable $e) {
    error_log('Event retrieval error: ' . $e->getMessage());

    http_response_code(500);
    require __DIR__ . '/../errors/500.php';
    exit;
}

if ($event === null) {
    http_response_code(404);
    require __DIR__ . '/../errors/404.php';
    exit;
}


$pageTitle = $event->getTitle();
$imagePath = $event->getImagePath();


// Restoring Participants (Admin)
if ($isAdmin) {
    try {
        $participants = $registrationController->index($eventId);
    } catch (Throwable $e) {
        error_log('Participants retrieval error: ' . $e->getMessage());
        $errors[] = 'Impossible de charger la liste des participants.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        verifyCsrfToken();

        // Get utm values
        $utm = [];
        foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $key) {
            $value = $_GET[$key] ?? null;
            $utm[$key] = is_string($value) ? $value : null;
        }

        // If connected user directly create 
        if (isset($_SESSION['user_id'])) {

            $email = $_SESSION['email'] ?? '';

            $registrationController->create(
                $email,
                $event->getId(),
                $utm['utm_source'],
                $utm['utm_medium'],
                $utm['utm_campaign']
            );

            header('Location: /events/view.php?id=' . $eventId);
            exit;
        }

        // Not Connected User
        $pendingVerificationController = new PendingVerificationController(new PendingVerificationRequests($pdo));

        $payload = [
            'event_id' => $event->getId() ?? null,
            'utm_source' => $_GET['utm_source'] ?? null,
            'utm_medium' => $_GET['utm_medium'] ?? null,
            'utm_campaign' => $_GET['utm_campaign'] ?? null
        ];

        $pendingVerificationController->create(
            email: $_POST['email'] ?? '',
            purpose: 'event_registration',
            payload: $payload
        );

        // Redirect to email address verification
        header('Location: /account/validation.php');
        exit;
    } catch (InvalidArgumentException $e) {
        $errors[] = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Event registration error: ' . $e->getMessage());
        $errors[] = 'Une erreur interne est survenue. Veuillez réessayer.';
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<?php require_once __DIR__ . '/../../components/head.php' ?>

<body>

    <?php require_once __DIR__ . '/../../components/header.php' ?>

    <main>
        <?php if (!empty($errors)): ?>

            <?php foreach ($errors as $error): ?>
                <p class="error">
                    <?= escape(translate($error)) ?>
                </p>
            <?php endforeach; ?>

        <?php else: ?>

            <article class="event-detail">
                <h1><?= escape($event->getTitle()) ?></h1>
                <p class="tagline"><strong><?= escape($event->getTagline()) ?></strong></p>

                <img src="<?= escape($imagePath) ?>" alt="<?= escape($event->getTitle()) ?>" />

                <section class="event-info">
                    <p><strong><?= escape(translate('Date et heure')) ?>:</strong> <?= escape($event->getDateTime()->format('d.m.Y - H:i')) ?></p>
                    <p>
                        <strong><?= escape(translate('Lieu')) ?> :</strong>
                        <?= escape($event->getAddress()) ?>, <?= escape($event->getCity()) ?>
                        <?php if ($event->getRoom()): ?>
                            (<?= escape(translate('Salle')) ?> :<?= escape($event->getRoom()) ?>)
                        <?php endif; ?>
                    </p>
                </section>

                <section class="event-description">
                    <h2><?= escape(translate('Description')) ?></h2>
                    <p><?= nl2br(escape($event->getDescription())) ?></p>
                </section>

                <?php if ($event->getCreatedAt()): ?>
                    <p><small><?= escape(translate('Publié le')) ?><?= escape($event->getCreatedAt()->format('d.m.Y à H:i')) ?></small></p>
                <?php endif; ?>

                <?php if ($isAdmin): ?>
                    <section class="event-participants">
                        <h2><?= escape(translate('Participants')) ?></h2>
                        <?php if (!empty($participants)): ?>
                            <p><?= escape(translate('Nombre de participants')) ?> : <?= count($participants) ?></p>

                            <ul>
                                <?php foreach ($participants as $participant): ?>
                                    <li><?= escape($participant->getEmail()) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><?= escape(translate('Aucun participant pour cet évènement.')) ?></p>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div>
                        <h3><?= escape(translate('S\'inscrire')) ?></h3>
                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= escape($_SESSION['csrf_token'] ?? '') ?>">

                            <div>
                                <?php if (isset($_SESSION['email'])): ?>
                                    <input
                                        type="hidden"
                                        name="email"
                                        value="<?= escape($_SESSION['email']) ?>">
                                <?php else: ?>
                                    <label for="email"><?= escape(translate('Adresse e-mail')) ?></label>
                                    <input
                                        placeholder="<?= escape(translate('Votre adresse email')) ?>"
                                        type="email"
                                        id="email"
                                        name="email"
                                        value="<?= escape($_POST['email'] ?? '') ?>"
                                        required>
                                <?php endif; ?>
                            </div>
                            <button type="submit"><?= escape(translate('Continuer')) ?></button>
                        </form>
                    </div>

            </article>

        <?php endif; ?>
    </main>

    <?php require_once __DIR__ . '/../../components/footer.php' ?>
</body>

</html>
