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
            ':event_id' => $registration->getEventId(),
            ':participant_id' => $registration->getParticipant()->getid(),
            ':registration_date' => $registration->getRegistrationDate()->format('Y-m-d H:i:s'),
            ':reminder_sent' => (int) $registration->isReminderSent(),
            ':utm_source' => $registration->getUtmSource(),
            ':utm_medium' => $registration->getUtmMedium(),
            ':utm_campaign' => $registration->getUtmCampaign()
        ]);
    }

    /**
     * Get a registration by its event and participant IDs
     * @param int $event_id The ID of the event
     * @param int $participant_id The ID of the participant
     * @return ?Event The event if found, null otherwise
     */
    public function getByEventAndParticipant(int $event_id, int $participant_id): ?Event {
        $sql = 'SELECT * FROM registrations WHERE event_id = :event_id AND participant_id = :participant_id';
        $stmt = $this->connection->prepare($sql);
        $stmt->execute([
            ':event_id' => $event_id,
            ':participant_id' => $participant_id
        ]);

        $registration = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($registration === false) {
            return null;
        }

        return new Event(
            $registration['title'],
            $registration['description'],
            $registration['tagline'],
            $registration['address'],
            $registration['city'],
            $registration['room'],
            new DateTime($registration['date_time']),
            $registration['image'],
            (int) $registration['created_by']
        );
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
        while ($registration = $stmt->fetch(PDO::FETCH_ASSOC)) {

            $participant = new Participant(
                email: $registration['email']
            );
            $participant->setID((int) $registration['id']);
            $participants[] = $participant;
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
        while ($registration = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $event = new Event(
                $registration['title'],
                $registration['description'],
                $registration['tagline'],
                $registration['address'],
                $registration['city'],
                $registration['room'],
                new DateTime($registration['date_time']),
                $registration['image'],
                (int) $registration['created_by']
            );
            $events[] = $event;
        }
        return $events;
    }
}
