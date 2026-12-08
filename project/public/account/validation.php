<?php

require_once __DIR__ . '/../../src/init.php';

use App\pendingVerifications\PendingVerificationController;
use App\pendingVerifications\PendingVerificationRequests;

use function App\services\verifyCsrfToken;
use function App\services\escape;
use function App\services\translate;

/* 
* Allow to validate a connection (email_temp session only)
*/

$errors = [];
$pageTitle = 'Validation du compte';

if (!$_SESSION['email_temp']) {
    header('Location: /account/revalidate.php');
    exit;
}

try {
    $pendingVerificationRequest = new PendingVerificationRequests($pdo);
    $pendingVerificationController = new PendingVerificationController($pendingVerificationRequest);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrfToken();

        $pendingVerificationController->validate(
            $_SESSION['email_temp'] ?? '',
            $_POST['verification_token'] ?? ''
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

        <h1><?= escape(translate('Vérifiez votre email')) ?></h1>
        <p>
            <?= escape(translate('Nous vous avons envoyé un lien de confirmation à l’adresse')) ?>
            <?= escape($_POST['email'] ?? '') ?>.
        </p>

        <?php foreach ($errors as $error): ?>
            <p class="error">
                <?= escape(translate($error)) ?>
            </p>
        <?php endforeach; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escape($_SESSION['csrf_token'] ?? '') ?>">

            <div>
                <label for="Verification token"><?= escape(translate('Token de vérification')) ?></label>
                <input
                    type="text"
                    id="verification_token"
                    name="verification_token"
                    length="6"
                    value="<?= escape($_POST['verification_token'] ?? '') ?>"
                    required
                    placeholder="<?= escape(translate('Code à 6 charactères')) ?>">
            </div>

            <button type="submit"><?= escape(translate('Valider')) ?></button>

        </form>

        <p><?= escape(translate('Vous n’avez pas reçu de code ?')) ?> <a href="/account/revalidate.php"><?= escape(translate('Renvoyer le code')) ?>.</a></p>
    </main>
    <?php require_once __DIR__ . '/../../components/footer.php' ?>
</body>

</html>
