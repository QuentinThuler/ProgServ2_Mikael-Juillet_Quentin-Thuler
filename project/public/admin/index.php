<?php

require_once __DIR__ . '/../../src/init.php';

use App\pendingVerifications\PendingVerificationController;
use App\pendingVerifications\PendingVerificationRequests;

use function App\services\verifyCsrfToken;
use function App\services\escape;
use function App\services\translate;

/* 
* Show admin dashboard (Admin only)
*/

$errors = [];
$pageTitle = 'Espace administrateur';

if (!$isAdmin) {
    header('Location: /account/login.php');
    exit;
}

// TODO : Implement a proper dashbord admin
try {
    $pendingVerificationRequest = new PendingVerificationRequests($pdo);
    $pendingVerificationController = new PendingVerificationController($pendingVerificationRequest);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrfToken();

        $pendingVerificationController->validate(
            $_SESSION['email_temp'] ?? null,
            $_POST['verification_token'] ?? null
        );

        header('Location: /index.php');
        exit;
    }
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

        <h1><?= escape(translate('Espace administrateur')) ?></h1>

        <?php foreach ($errors as $error): ?>
            <p class="error">
                <?= escape(translate($error)) ?>

            </p>
        <?php endforeach; ?>

    </main>
    <?php require_once __DIR__ . '/../../components/footer.php' ?>
</body>

</html>
