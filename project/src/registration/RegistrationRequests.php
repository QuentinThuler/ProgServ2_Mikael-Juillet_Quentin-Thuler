<?php

namespace App\registration;

use App\event\Event;
use App\participant\Participant;
use DateTime;
use PDO;

class RegistrationRequests {
    private PDO $connection;

    public function __construct(PDO $connection) {
        $this->connection = $connection;
    }

    /**
     * Create a new registration in the database
     * @param Registration $registration The registration to be created
     * @return void
     */
    public function create(Registration $registration): void {
        $sql = 'INSERT INTO registrations (event_id, participant_id, registration_date, reminder_sent, utm_source, utm_medium, utm_campaign) VALUES (:event_id, :participant_id, :registration_date, :reminder_sent, :utm_source, :utm_medium, :utm_campaign)';

        $stmt = $this->connection->prepare($sql);
        $stmt->execute([
            ':event_id' => $registration->getEvent()->getId(),
            ':participant_id' => $registration->getParticipant()->getid(),
            ':registration_date' => $registration->getRegistrationDate()->format('Y-m-d H:i:s'),
            ':reminder_sent' => (int) $registration->isReminderSent(),
            ':utm_source' => $registration->getUtmSource(),
            ':utm_medium' => $registration->getUtmMedium(),
            ':utm_campaign' => $registration->getUtmCampaign()
        ]);
    }

    /**
     * Get a registration by event ID and participant ID
     * @param int $event_id The ID of the event
     * @param int $participant_id The ID of the participant
     * @return Registration|null The registration if found, null otherwise
     */
    public function getByEventAndParticipant(
        int $event_id,
        int $participant_id
    ): ?Registration {
        $sql = '
        SELECT
            r.*,
            e.title,
            e.description,
            e.tagline,
            e.address,
            e.city,
            e.room,
            e.date_time,
            e.image,
            e.created_by,
            p.email
        FROM registrations r
        INNER JOIN events e ON e.id = r.event_id
        INNER JOIN participants p ON p.id = r.participant_id
        WHERE r.event_id = :event_id
        AND r.participant_id = :participant_id
        LIMIT 1';

        $stmt = $this->connection->prepare($sql);
        $stmt->execute([
            ':event_id' => $event_id,
            ':participant_id' => $participant_id
        ]);
        $registration = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($registration === false) {
            return null;
        }
        return $this->createRegistration($registration);
    }

    /**
     * Get all participants for a specific event
     * @param int $event_id The ID of the event
     * @return array The list of participants
     */
    public function getAllParticipantsForEvent(int $event_id): array {
        $sql = '
        SELECT p.*
        FROM registrations r
        INNER JOIN participants p ON p.id = r.participant_id
        WHERE r.event_id = :event_id';

        $stmt = $this->connection->prepare($sql);
        $stmt->execute([':event_id' => $event_id]);

        $participants = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $participants[] = $this->createParticipant($data);
        }

        return $participants;
    }

    /**
     * Get all events for a specific participant
     * @param int $participant_id The ID of the participant
     * @return array The list of events
     */
    public function getAllEventsForParticipant(int $participant_id): array {
        $sql = '
        SELECT e.*
        FROM registrations r
        INNER JOIN events e ON e.id = r.event_id
        WHERE r.participant_id = :participant_id';

        $stmt = $this->connection->prepare($sql);
        $stmt->execute([':participant_id' => $participant_id]);

        $events = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $events[] = $this->createEvent($data);
        }
        return $events;
    }

    // PRIVATE METHODS

    /**
     * Create an Event object from database data
     * @param array $data The database row data
     * @return Event The created Event object
     */
    private function createEvent(array $data): Event {
        $event = new Event(
            $data['title'],
            $data['description'],
            $data['tagline'],
            $data['address'],
            $data['city'],
            $data['room'],
            new DateTime($data['date_time']),
            $data['image'],
            (int) $data['created_by']
        );
        $event->setEventAllValues((int) $data['id'], new DateTime($data['creation_date']));
        return $event;
    }

    /**
     * Create a Participant object from database data
     * @param array $data The database row data
     * @return Participant The created Participant object
     */
    private function createParticipant(array $data): Participant {
        $participant = new Participant(
            email: $data['email']
        );

        $participant->setID((int) $data['id']);

        return $participant;
    }

    /**
     * Create a Registration object from database data
     * @param array $data The database row data
     * @return Registration The created Registration object
     */
    private function createRegistration(array $data): Registration {
        return new Registration(
            event: $this->createEvent($data),
            participant: $this->createParticipant($data),
            registration_date: new DateTime($data['registration_date']),
            reminder_sent: (bool) $data['reminder_sent'],
            utm_source: $data['utm_source'],
            utm_medium: $data['utm_medium'],
            utm_campaign: $data['utm_campaign']
        );
    }
}
