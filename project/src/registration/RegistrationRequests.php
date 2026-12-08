<?php

namespace App\registration;

use App\event\Event;
use App\participant\Participant;
use DateTime;
use PDO;

class RegistrationRequests {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function create(Registration $registration): int {
        $stmt = $this->pdo->prepare("INSERT INTO registrations (event_id, participant_id, registration_date, reminder_sent, utm_source, utm_medium, utm_campaign) VALUES (:event_id, :participant_id, :registration_date, :reminder_sent, :utm_source, :utm_medium, :utm_campaign)");
        $stmt->execute([
            ':event_id' => $registration->getEventId(),
            ':participant_id' => $registration->getParticipant()->getid(),
            ':registration_date' => $registration->getRegistrationDate()->format('Y-m-d H:i:s'),
            ':reminder_sent' => (int) $registration->isReminderSent(),
            ':utm_source' => $registration->getUtmSource(),
            ':utm_medium' => $registration->getUtmMedium(),
            ':utm_campaign' => $registration->getUtmCampaign()
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // get by event id and participant id 
    public function getByEventAndParticipant(int $event_id, int $participant_id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM registrations WHERE event_id = :event_id AND participant_id = :participant_id");
        $stmt->execute([
            ':event_id' => $event_id,
            ':participant_id' => $participant_id
        ]);
        $registration = $stmt->fetch(PDO::FETCH_ASSOC);
        return $registration ?: null;
    }

    public function getAllParticipantsForEvent(int $event_id): array {
        $stmt = $this->pdo->prepare("SELECT * FROM registrations WHERE event_id = :event_id");
        $stmt->execute([':event_id' => $event_id]);

        //check if not empty
        if ($stmt->rowCount() === 0) {
            return [];
        }

        $participants = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $registration) {
            $participantNew = new Participant(email: $registration['email']);
            $participantNew->setID($registration['participant_id']);
            $participants[] = $participantNew;
        }
        return $participants;
    }

    public function getAllEventsForParticipant(int $participant_id): array {
        $stmt = $this->pdo->prepare("SELECT * FROM registrations WHERE participant_id = :participant_id");
        $stmt->execute([':participant_id' => $participant_id]);
        if ($stmt->rowCount() === 0) {
            return [];
        }

        $events = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $registration) {
            $eventNew = new Event(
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

            $events[] = $eventNew;
        }
        return $events;
    }
}
