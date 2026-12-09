<?php

namespace App\user;

use App\participant\Participant;
use App\participant\ParticipantRequests;
use App\pendingVerifications\IVerificationHandler;
use App\role\RoleRequests;
use ImageDirectory;
use InvalidArgumentException;
use RuntimeException;

use function App\services\normalizeEmail;
use function App\services\normalizePositiveInt;
use function App\services\normalizeString;

class UserController implements IVerificationHandler {
    private UserRequests $userRequests;
    private ParticipantRequests $participantRequests;
    private RoleRequests $roleRequests;

    public function __construct(
        UserRequests $userRequests,
        ParticipantRequests $participantRequests,
        RoleRequests $roleRequests
    ) {
        $this->userRequests = $userRequests;
        $this->participantRequests = $participantRequests;
        $this->roleRequests = $roleRequests;
    }

    public function index(): array {
        return $this->userRequests->getAll();
    }

    /**
     * Show a user by their ID
     * @param int $id The user ID
     * @return ?User The user if found, null otherwise
     */
    public function show(int $id): ?User {
        return $this->userRequests->getById($id);
    }

    /**
     * Create a new user
     * @param string $email The user's email
     * @param string $name The user's name
     * @param string $password The user's password
     * @param ?string $description The user's description (optional)
     * @param ?string $image The user's image URL (optional)
     * @param ?string $linkedin The user's LinkedIn profile URL (optional)
     * @param ?string $phone The user's phone number (optional)
     * @return void
     */
    public function create(
        string $email,
        string $name,
        string $password,
        ?string $description = null,
        ?string $image = null,
        ?string $linkedin = null,
        ?string $phone = null
    ): void {
        $email = normalizeEmail($email);
        $name = normalizeString($name, maxLength: 100, fieldName: 'Le nom');
        $description = normalizeString($description, maxLength: 500, fieldName: 'La description');
        $image = normalizeString($image);
        $linkedin = normalizeString($linkedin, maxLength: 255, fieldName: 'Le profil LinkedIn');
        $phone = normalizeString($phone, maxLength: 20, fieldName: 'Le numéro de téléphone');
        $password = normalizeString($password);

        $this->userValidation($name, $password);

        // Get the participant by email
        $participant = $this->participantRequests->getByEmail($email);

        // If the participant does not exist, create a new participant
        if (!$participant) {
            $newParticipant = new Participant($email);
            $this->participantRequests->create($newParticipant);
            $participant = $this->participantRequests->getByEmail($email);
        }

        // Check if a user already exists for this participant
        $existingUser = $this->userRequests->getUserByParticipantId(
            $participant->getId()
        );
        if ($existingUser) throw new RuntimeException('Un compte existe déjà avec cette adresse e-mail.');

        // Get the role for the new user (default role is "User")
        $role = $this->roleRequests->getroleByName('User');
        if ($role === null) {
            throw new RuntimeException('Le rôle est introuvable.');
        }

        if (password_get_info($password)['algo'] === null) $password = password_hash($password, PASSWORD_DEFAULT);

        // Create the new user
        $user = new User(
            $participant,
            $name,
            $password,
            $role,
            $description,
            $image,
            $linkedin,
            $phone
        );

        $this->userRequests->create($user);
    }

    /**
     * Update an existing user
     * @param User $user The user to update
     * @return void
     */
    public function update(User $user): void {

        $id = normalizePositiveInt($user->getId());
        $email = normalizeEmail($user->getParticipant()->getEmail());
        $name = normalizeString($user->getName(), maxLength: 100, fieldName: 'Le nom');
        $description = normalizeString($user->getDescription(), maxLength: 500, fieldName: 'La description');
        $image = normalizeString($user->getImage());
        $linkedin = normalizeString($user->getLinkedIn(), maxLength: 255, fieldName: 'Le profil LinkedIn');
        $phone = normalizeString($user->getPhone(), maxLength: 20, fieldName: 'Le numéro de téléphone');
        $password = normalizeString($user->getPassword());

        $this->userValidation($name, $password);

        imageChecker($user->getImageFile());
        $imageUpload = (defined('IMAGE_UPLOAD_ENABLED') && IMAGE_UPLOAD_ENABLED) ? $user->getImageFile() : null;

        $existingUser = $this->userRequests->getById($id);
        if ($existingUser === null) {
            throw new RuntimeException('Utilisateur introuvable.');
        }

        $imagePath = saveImage($imageUpload, ImageDirectory::USERS);
        $user->setImage($imagePath);

        if ($image !== null && $image !== '') {
            deleteImage($image);
        }

        new User(
            $existingUser->getParticipant(),
            $name,
            $password,
            $existingUser->getRole(), 
            $description,
            $imagePath,
            $linkedin,
            $phone
        );

        $this->userRequests->update($user);
    }

    // DELETE
    public function delete(int $id): void {
        $user = $this->userRequests->getById($id);

        if ($user === null) {
            throw new RuntimeException('Utilisateur introuvable.');
        }

        $this->userRequests->delete($user);

        $_SESSION = [];
        session_destroy();
        header('Location: /index.php');
        exit;
    }

    public function connect(string $email, string $password) {
        $email = normalizeEmail($email);
        $password = normalizeString($password);

        $this->userValidation($email, $password);

        // Get the participant by email
        $participant = $this->participantRequests->getByEmail($email);

        if (!$participant) {
            throw new InvalidArgumentException('La connexion a échoué, veuillez vérifier votre mot de passe ou email.');
        }

        // Check if a user already exists for this participant
        $user = $this->userRequests->getUserByParticipantId(
            $participant->getId()
        );
        if (!$user) throw new InvalidArgumentException('La connexion a échoué, veuillez vérifier votre mot de passe ou email.');

        if (password_verify($password, $user->getPassword())) {
            $_SESSION['user_id'] = $user->getId();
            $_SESSION['email'] = $user->getEmail();
            $_SESSION['role'] = $user->getRole()->getName();

            header('Location: /index.php');
            exit;
        }

        throw new InvalidArgumentException('La connexion a échoué, veuillez vérifier votre mot de passe ou email.');
    }

    /**
     * Handle the creation of a new user after email verification
     * @param string $email The user's email
     * @param array $payload The user data
     * @return void
     */
    public function handle(string $email, array $payload): void {

        $this->create(
            $email,
            $payload['name'],
            $payload['password'],
            $payload['description'] ?? null,
            $payload['image'] ?? null,
            $payload['linkedin'] ?? null,
            $payload['phone'] ?? null
        );
    }

    // PRIVATE METHODS

    private function userValidation(string $name, string $password): void {

        if (trim($name) === '') {
            throw new InvalidArgumentException('Le nom est obligatoire.');
        }

        if ($password === ''|| strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Le mot de passe doit contenir au moins 8 caractères.'
            );
        }
    }
}
