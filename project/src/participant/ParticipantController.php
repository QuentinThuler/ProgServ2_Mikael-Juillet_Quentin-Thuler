<?php

namespace App\participant;

use InvalidArgumentException;

use function App\services\normalizeEmail;

class ParticipantController {
    private ParticipantRequests $participantRequests;

    public function __construct(ParticipantRequests $participantRequests) {
        $this->participantRequests = $participantRequests;
    }

    public function index(): array {
        return $this->participantRequests->getAll();
    }

    /**
     * Create a new participant in the database
     * @param string $email The email of the participant to be created
     * @return void
     * @throws InvalidArgumentException
     */
    public function create(string $email): void {

        $email = normalizeEmail($email);

        $participant = new Participant($email);
        $existingParticipant = $this->participantRequests->getByEmail($email);

        if (!$existingParticipant) {
            $this->participantRequests->create($participant);
        } else {
            throw new InvalidArgumentException('Un participant avec cet e-mail existe déjà.');
        }
    }
}
