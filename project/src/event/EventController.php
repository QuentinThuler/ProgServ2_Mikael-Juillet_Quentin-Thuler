<?php

namespace App\event;

use DateTime;
use ImageDirectory;
use InvalidArgumentException;
use RuntimeException;

use function App\services\normalizePositiveInt;
use function App\services\normalizeString;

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
        $id = normalizePositiveInt($id);
        return $this->eventRequests->getEventById($id);
    }

    public function create(array $postData, ?array $imageFile, int $userId): int {

        $title = normalizeString($postData['title'], maxLength: 255, fieldName: 'Le titre');
        $description = normalizeString($postData['description'], maxLength: 500, fieldName: 'La description');
        $tagline = normalizeString($postData['tagline'], maxLength: 80, fieldName: 'La phrase d\'accroche');
        $address = normalizeString($postData['address'], maxLength: 60, fieldName: 'L\'adresse');
        $city = normalizeString($postData['city'], maxLength: 40, fieldName: 'La ville');
        $room = normalizeString($postData['room'], maxLength: 20, fieldName: 'La salle');
        $dateTimeStr = normalizeString($postData['date_time']);

        $imageUpload = (defined('IMAGE_UPLOAD_ENABLED') && IMAGE_UPLOAD_ENABLED) ? $imageFile : null;

        $this->validateEvent(
            $title,
            $description,
            $tagline,
            $address,
            $city,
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
            throw new RuntimeException("Une erreur est survenue lors de l'ajout de l'évènement.");
        }

        return $newEventId;
    }

    private function validateEvent(
        string $title,
        string $description,
        string $tagline,
        string $address,
        string $city,
        string $dateTimeStr,
        ?array $imageFile = null
    ): void {
        if ($title === '') {
            throw new InvalidArgumentException("Le titre est obligatoire.");
        }

        if ($description === '') {
            throw new InvalidArgumentException("La description est obligatoire.");
        }

        if ($tagline === '') {
            throw new InvalidArgumentException("La phrase d'accroche est obligatoire.");
        }

        if ($address === '') {
            throw new InvalidArgumentException("L'adresse est obligatoire.");
        }

        if ($city === '') {
            throw new InvalidArgumentException("La ville est obligatoire.");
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
