<?php

namespace App\pendingVerifications;

use App\mailer\Mailer;
use DateTime;
use Exception;
use InvalidArgumentException;
use RuntimeException;

use function App\services\compareToken;
use function App\services\encriptToken;
use function App\services\generateToken;
use function App\services\normalizeEmail;
use function App\services\normalizeString;
use function App\services\translate;

class PendingVerificationController {
    private PendingVerificationRequests $pendingVerificationRequests;

    public function __construct(PendingVerificationRequests $pendingVerificationRequests) {
        $this->pendingVerificationRequests = $pendingVerificationRequests;
    }

    /**
     * Create a new pending verification in the database
     * @param string $email The email of the user requesting verification
     * @param string $purpose The purpose of the verification
     * @param array $payload The data to be verified
     * @return void
     * @throws InvalidArgumentException
     */
    public function create(string $email, string $purpose, array $payload): void {

        $email = normalizeEmail($email);

        $_SESSION['email_temp'] = $email;

        $token = generateToken(6);
        $encryptedToken = encriptToken($token);

        if (isset($payload['password']) && $payload['password'] !== '') {
            $payload['password'] = password_hash($payload['password'], PASSWORD_DEFAULT);
        }

        $pendingVerification = new PendingVerification($email, $encryptedToken, $purpose, payload: $payload);
        $existingPendingVerification = $this->pendingVerificationRequests->getByEmail($email);

        if (!$existingPendingVerification) {
            $this->pendingVerificationRequests->create($pendingVerification);
        } else {
            $this->pendingVerificationRequests->update($pendingVerification);
        }

        // Mail
        try {
            $this->sendVerificationEmail($email, $token);
        } catch (Exception $e) {
            error_log("Error sending the verification email: " . $e->getMessage());
            throw new RuntimeException("Erreur lors de l'envoi de l'email de vérification. Veuillez réessayer plus tard.");
        }
    }

    /**
     * Validate a pending verification
     * @param string $email The email of the user requesting verification
     * @param string $token The token to validate
     * @return void
     * @throws InvalidArgumentException
     */
    public function validate(string $email, string $token): void {
        $token = normalizeString($token, maxLength: 6, fieldName: 'Le token');
        $email = normalizeEmail($email);

        $existingPendingVerification = $this->pendingVerificationRequests->getByEmail($email);

        if (!$existingPendingVerification) {
            throw new InvalidArgumentException('Aucune demande de vérification en attente trouvée pour cet e-mail.');
        }

        if (
            $existingPendingVerification->getTokenExpiresAt() > new DateTime()
            && compareToken($token, $existingPendingVerification->getTokenHash())
        ) {
            $verificationHandler = VerificationHandlerFactory::handle($existingPendingVerification->getPurpose());
            $this->pendingVerificationRequests->delete($email);
            $verificationHandler->handle($email, $existingPendingVerification->getPayload());
        } else {
            throw new InvalidArgumentException('Le code de vérification est invalide ou a expiré.');
        }

        unset($_SESSION["email_temp"]);
    }

    /**
     * Revalidate a pending verification
     * @param string $email The email of the user requesting revalidation
     * @return void
     * @throws InvalidArgumentException
     */
    public function revalidate(string $email): void {
        $email = normalizeEmail($email);

        $_SESSION['email_temp'] = $email;

        $token = generateToken(6);
        $encryptedToken = encriptToken($token);

        $pendingVerification = new PendingVerification(email: $email, tokenHash: $encryptedToken, purpose: "");
        $existingPendingVerification = $this->pendingVerificationRequests->getByEmail($email);

        if (!$existingPendingVerification) {
            throw new InvalidArgumentException('Aucune demande de vérification en attente trouvée pour cet e-mail.');
        } else {
            $this->pendingVerificationRequests->updateToken($pendingVerification);
        }

        try {
            $this->sendVerificationEmail($email, $token);
        } catch (Exception $e) {
            error_log("Error sending the verification email: " . $e->getMessage());
            throw new RuntimeException("Erreur lors de l'envoi de l'email de vérification. Veuillez réessayer plus tard.");
        }
}

    private function sendVerificationEmail(string $to, string $token): void {
        $mailer = new Mailer();
        $code = $token;
        ob_start();
        require __DIR__ . "/../mailer/emailTemplate.php";
        $body = ob_get_clean();

        $mailer->send(
            to: $to,
            subject: translate('Vérification du compte'),
            body: $body,
            altBody: (translate('Bonjour') . ', ' . $to . ' ' . translate('Voici votre code de vérification :') . $code . ' ' . translate('Ce code vous permettra de vérifier votre adresse email.') . ' ' . 'https://heig-progserv.mikaeljuillet.ch/account/validation.php' . ' ' . translate('Merci de ne pas répondre à cet email.'))
        );

        error_log("Token generated for $email: $token");
    }
}
