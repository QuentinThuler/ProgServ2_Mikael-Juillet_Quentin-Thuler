<?php

namespace App\event;

use DateTime;
use Exception;
use ImageDirectory;
use InvalidArgumentException;

class EventController {
    private EventRequests $eventRequests;

    public function __construct(EventRequests $eventRequests) {
        $this->eventRequests = $eventRequests;
    }

    public function index(): array {
        return $this->eventRequests->getAllEvents();
    }

    public function upcoming(): array {
        return $this->eventRequests->getUpcomingEvents();
    }

    public function show(int $id): ?Event {
        return $this->eventRequests->getEventById($id);
    }

    public function create(array $postData, ?array $imageFile, int $userId): int {
        $title = trim($postData['title'] ?? '');
        $description = trim($postData['description'] ?? '');
        $tagline = trim($postData['tagline'] ?? '');
        $address = trim($postData['address'] ?? '');
        $city = trim($postData['city'] ?? '');
        $room = trim($postData['room'] ?? '');
        $dateTimeStr = trim($postData['date_time'] ?? '');

        $imageUpload = (defined('IMAGE_UPLOAD_ENABLED') && IMAGE_UPLOAD_ENABLED) ? $imageFile : null;

        $this->validateEvent(
            $title,
            $description,
            $tagline,
            $address,
            $city,
            $room,
            $dateTimeStr,
            $imageUpload
        );

        $imagePath = saveImage($imageUpload, ImageDirectory::EVENTS);

        $event = new Event(
            $title,
            $description,
            $tagline,
            $address,
            $city,
            $room !== '' ? $room : null,
            new DateTime($dateTimeStr),
            $imagePath,
            $userId
        );

        $newEventId = $this->eventRequests->create($event);

        if ($newEventId === null) {
            throw new Exception("Une erreur est survenue lors de l'ajout de l'évènement.");
        }

        return $newEventId;
    }

    private function validateEvent(
        string $title,
        string $description,
        string $tagline,
        string $address,
        string $city,
        string $room,
        string $dateTimeStr,
        ?array $imageFile = null
    ): void {
        if ($title === '') {
            throw new InvalidArgumentException("Le titre est obligatoire.");
        }
        if (mb_strlen($title) > 255) {
            throw new InvalidArgumentException("Le titre ne peut pas faire plus de 255 caractères.");
        }

        if ($description === '') {
            throw new InvalidArgumentException("La description est obligatoire.");
        }
        if (mb_strlen($description) > 500) {
            throw new InvalidArgumentException("La description ne peut pas faire plus de 500 caractères.");
        }

        if ($tagline === '') {
            throw new InvalidArgumentException("La phrase d'accroche est obligatoire.");
        }
        if (mb_strlen($tagline) > 80) {
            throw new InvalidArgumentException("La phrase d'accroche ne peut pas faire plus de 80 caractères.");
        }

        if ($address === '') {
            throw new InvalidArgumentException("L'adresse est obligatoire.");
        }
        if (mb_strlen($address) > 60) {
            throw new InvalidArgumentException("L'adresse ne peut pas faire plus de 60 caractères.");
        }

        if ($city === '') {
            throw new InvalidArgumentException("La ville est obligatoire.");
        }
        if (mb_strlen($city) > 40) {
            throw new InvalidArgumentException("La ville ne peut pas faire plus de 40 caractères.");
        }

        if (mb_strlen($room) > 20) {
            throw new InvalidArgumentException("La salle ne peut pas faire plus de 20 caractères.");
        }

        if ($dateTimeStr === '') {
            throw new InvalidArgumentException("La date et l'heure sont obligatoires.");
        }
        $date = DateTime::createFromFormat('Y-m-d\TH:i', $dateTimeStr);
        if ($date === false || $date->format('Y-m-d\TH:i') !== $dateTimeStr) {
            throw new InvalidArgumentException("La date et l'heure ne sont pas valides.");
        }

        // Validate the image
        imageChecker($imageFile);
    }
}
