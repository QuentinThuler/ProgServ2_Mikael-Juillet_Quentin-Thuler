<?php

namespace App\registration;

use App\event\Event;
use App\participant\Participant;
use DateTime;

class Registration {
    private ?int $id;
    private Event $event;
    private Participant $participant;
    private DateTime $registration_date;
    private bool $reminder_sent;
    private ?string $utm_source;
    private ?string $utm_medium;
    private ?string $utm_campaign;

    public function __construct(
        Event $event,
        Participant $participant,
        DateTime $registration_date,
        ?bool $reminder_sent = false,
        ?string $utm_source = null,
        ?string $utm_medium = null,
        ?string $utm_campaign = null
    ) {
        $this->event = $event;
        $this->participant = $participant;
        $this->registration_date = $registration_date;
        $this->reminder_sent = $reminder_sent;
        $this->utm_source = $utm_source;
        $this->utm_medium = $utm_medium;
        $this->utm_campaign = $utm_campaign;
    }

    public function getId(): int {
        return $this->id;
    }

    public function setId(int $id): void {
        $this->id = $id;
    }

    public function getEvent(): Event {
        return $this->event;
    }

    public function getParticipant(): Participant {
        return $this->participant;
    }

    public function getRegistrationDate(): DateTime {
        return $this->registration_date;
    }

    public function isReminderSent(): bool {
        return $this->reminder_sent;
    }

    public function getUtmSource(): ?string {
        return $this->utm_source;
    }

    public function getUtmMedium(): ?string {
        return $this->utm_medium;
    }

    public function getUtmCampaign(): ?string {
        return $this->utm_campaign;
    }
}
