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
use function App\services\translate;
use function App\services\verifyCsrfToken;

// TODO : missing try catch, can be cleaned and translated

// Address exemple : http://localhost:8080/events/view.php?id=1 
$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if (!$eventId) {
    http_response_code(400);
    die("Identifiant d'évènement invalide.");
}

$eventRequests = new EventRequests($pdo);
$eventController = new EventController($eventRequests);
$registrationRequests = new RegistrationRequests($pdo);
$registrationController = new RegistrationController($registrationRequests, $eventRequests, new ParticipantRequests($pdo));

$event = $eventController->show($eventId);

if (!$event) {
    http_response_code(404);
    die("Évènement introuvable.");
}

$pageTitle = $event->getTitle();
$imagePath = $event->getImagePath();
$hasValidImage = $imagePath !== null && str_starts_with($imagePath, '/uploads/events/');

if ($isAdmin) {
    $participants = $registrationController->index($eventId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {
        $pendingVerificationRequest = new PendingVerificationRequests($pdo);
        $pendingVerificationController = new PendingVerificationController($pendingVerificationRequest);

        verifyCsrfToken();

        if (isset($_SESSION['user_id'])) {
            $registrationController->create(
                $_SESSION['email'],
                $event->getId() ?? null,
                $_GET['utm_source'] ?? null,
                $_GET['utm_medium'] ?? null,
                $_GET['utm_campaign'] ?? null
            );
        }else {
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
        }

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

        header('Location: /account/validation.php');
        exit;
    } catch (InvalidArgumentException | RuntimeException $e) {
        $errors[] = $e->getMessage();
    } catch (Throwable $e) {
        error_log($e->getMessage());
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
        <article class="event-detail">
            <h1><?= escape($event->getTitle()) ?></h1>
            <p class="tagline"><strong><?= escape($event->getTagline()) ?></strong></p>

            <?php if ($hasValidImage): ?>
                <img src="<?= escape($imagePath) ?>" alt="<?= escape($event->getTitle()) ?>" />
            <?php endif; ?>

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
    </main>

    <?php require_once __DIR__ . '/../../components/footer.php' ?>
</body>

</html>
