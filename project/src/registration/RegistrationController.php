<?php

namespace App\registration;

use App\event\EventRequests;
use App\participant\Participant;
use App\participant\ParticipantRequests;
use App\pendingVerifications\IVerificationHandler;

class RegistrationController implements IVerificationHandler {

    private RegistrationRequests $registrationRequests;
    private EventRequests $eventRequests;
    private ParticipantRequests $participantRequests;

    public function __construct(RegistrationRequests $registrationRequests, EventRequests $eventRequests, ParticipantRequests $participantRequests) {
        $this->registrationRequests = $registrationRequests;
        $this->eventRequests = $eventRequests;
        $this->participantRequests = $participantRequests;
    }

    public function create(string $email, int $eventId, ?string $utmSource, ?string $utmMedium, ?string $utmCampaign): void {

        $email = trim($email);
        $eventId = filter_var($eventId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        $utmSource = $utmSource ? trim($utmSource) : null;
        $utmMedium = $utmMedium ? trim($utmMedium) : null;
        $utmCampaign = $utmCampaign ? trim($utmCampaign) : null;

        $participant = $this->getParticipant($email);
        $event = $this->eventRequests->getEventById($eventId);

        if (!$participant || !$event) {
            throw new \Exception("Invalid participant or event.");
        }

        $registration = $this->registrationRequests->getByEventAndParticipant($event->getId(), $participant->getId());

        if (!$registration) {
            $this->registrationRequests->create(
                new Registration(
                    event_id: $event->getId(),
                    participant: $participant,
                    registration_date: new \DateTime(),
                    reminder_sent: false,
                    utm_source: $utmSource,
                    utm_medium: $utmMedium,
                    utm_campaign: $utmCampaign
                )
            );
        } else {
            throw new \Exception("Participant is already registered for this event.");
        }
    }

    public function handle(string $email, array $payload): void {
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
     * @return array
     */
    public function index(int $eventId): array {
        $eventId = filter_var($eventId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        $event = $this->eventRequests->getEventById($eventId);

        if (!$event) {
            throw new \Exception("Invalid participant or event.");
        }

        return $this->registrationRequests->getAllParticipantsForEvent($eventId);
    }

    /**
     * Show all events for a specific participant.
     *
     * @param string $email
     * @return array
     */
    public function show(string $email): array {
        $email = trim($email);
        $participant = $this->getParticipant($email);

        if (!$participant) {
            throw new \Exception("Invalid participant or event.");
        }

        return $this->registrationRequests->getAllEventsForParticipant($participant->getId());
    }

    private function getParticipant(string $email): Participant {
        return $this->participantRequests->getByEmail($email);
    }
}
