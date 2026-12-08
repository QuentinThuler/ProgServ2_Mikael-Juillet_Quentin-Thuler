<?php

namespace App\registration;

use App\event\EventRequests;
use App\participant\Participant;
use App\participant\ParticipantRequests;
use App\pendingVerifications\IVerificationHandler;
use InvalidArgumentException;

use function App\services\normalizeEmail;
use function App\services\normalizePositiveInt;
use function App\services\normalizeString;

class RegistrationController implements IVerificationHandler {
    private RegistrationRequests $registrationRequests;
    private EventRequests $eventRequests;
    private ParticipantRequests $participantRequests;

    public function __construct(
    RegistrationRequests $registrationRequests, 
    EventRequests $eventRequests, 
    ParticipantRequests $participantRequests
    ) {
        $this->registrationRequests = $registrationRequests;
        $this->eventRequests = $eventRequests;
        $this->participantRequests = $participantRequests;
    }

    /**
     * Create a new registration for a participant to an event.
     * @param string $email The email of the participant
     * @param int $eventId The ID of the event
     * @param string|null $utmSource The UTM source (optional)
     * @param string|null $utmMedium The UTM medium (optional)
     * @param string|null $utmCampaign The UTM campaign (optional)
     * @return void
     * @throws InvalidArgumentException
     */
    public function create(
        string $email,
        int $eventId,
        ?string $utmSource = null,
        ?string $utmMedium = null,
        ?string $utmCampaign = null
    ) : void {
        //normalize values
        $email = normalizeEmail($email);
        $eventId = normalizePositiveInt($eventId);
        $utmSource = normalizeString($utmSource, maxLength: 255, fieldName: 'UTM Source');
        $utmMedium = normalizeString($utmMedium, maxLength: 255, fieldName: 'UTM Medium');
        $utmCampaign = normalizeString($utmCampaign, maxLength: 255, fieldName: 'UTM Campaign');

        $participant = $this->getParticipant($email);
        $event = $this->eventRequests->getEventById($eventId);

        if (!$participant || !$event) {
            throw new InvalidArgumentException("Participant ou événement non valide.");
        }

        $registration = $this->registrationRequests->getByEventAndParticipant($event->getId(), $participant->getId());

        if (!$registration) {
            $this->registrationRequests->create(
                new Registration(
                    event: $event,
                    participant: $participant,
                    registration_date: new \DateTime(),
                    reminder_sent: false,
                    utm_source: $utmSource,
                    utm_medium: $utmMedium,
                    utm_campaign: $utmCampaign
                )
            );
        }
    }

    /**
     * Handle the registration process for a participant to an event.
     * @param string $email The email of the participant
     * @param array $payload The payload containing event ID and optional UTM parameters
     * @return void
     * @throws InvalidArgumentException
     */
    public function handle(string $email, array $payload): void {
        $email = normalizeEmail($email);
        $participant = $this->participantRequests->getByEmail($email);

        if (!$participant) {
            $this->participantRequests->create(new Participant(email: $email));
        }

        $this->create(
            email: $email,
            eventId: (int) $payload['event_id'],
            utmSource: $payload['utm_source'] ?? null,
            utmMedium: $payload['utm_medium'] ?? null,
            utmCampaign: $payload['utm_campaign'] ?? null
        );
    }

    /**
     * Show all participants for a specific event.
     *
     * @param int $eventId
     * @return array Participants registered for the event
     * @throws InvalidArgumentException

     */
    public function index(int $eventId): array {
        $eventId = normalizePositiveInt($eventId);
        $event = $this->eventRequests->getEventById($eventId);

        if (!$event) {
            throw new InvalidArgumentException("Participant ou événement non valide.");
        }

        return $this->registrationRequests->getAllParticipantsForEvent($eventId);
    }

    /**
     * Show all events for a specific participant.
     *
     * @param string $email
     * @return array Events the participant is registered for
     * @throws InvalidArgumentException
     */
    public function show(string $email): array {
        $email = normalizeEmail($email);
        $participant = $this->getParticipant($email);

        if (!$participant) {
            throw new InvalidArgumentException("Participant ou événement non valide.");
        }

        return $this->registrationRequests->getAllEventsForParticipant($participant->getId());
    }
    
    // PRIVATE METHODS

    /**
     * Get a participant by their email.
     * @param string $email The email of the participant
     * @return Participant The participant object
     */
    private function getParticipant(string $email): Participant {
        return $this->participantRequests->getByEmail($email);
    }
}
