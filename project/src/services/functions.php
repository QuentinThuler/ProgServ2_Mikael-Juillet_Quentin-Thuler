<?php

namespace App\services;

use InvalidArgumentException;

function escape(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function translate(string $key): string {
    global $translations, $language;

    return $translations[$language][$key] ?? $key;
}

// Normalizsations

/**
 * Normalize an email address by trimming whitespace and validating its format.
 * @param string $email The email address to normalize
 * @return string The normalized email address
 * @throws InvalidArgumentException
 */
function normalizeEmail(string $email): string {
    if (!is_string($email)) {
        throw new InvalidArgumentException('Adresse e-mail non valide.');
    }
    $email = trim($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException("Adresse e-mail non valide.");
    }
    if (mb_strlen($email) > 255) {
        throw new InvalidArgumentException(
            'L\'adresse e-mail ne peut pas dépasser 255 caractères.'
        );
    }
    return $email;
}

/**
 * Normalize a string by trimming whitespace and validating its length.
 * @param string|null $value The string to normalize
 * @param bool $trim Whether to trim whitespace
 * @param bool $emptyAsNull Whether to treat empty strings as null
 * @param int|null $maxLength The maximum allowed length
 * @return string|null The normalized string or null if empty and $emptyAsNull is true
 * @throws InvalidArgumentException
 */

function normalizeString(
    ?string $value,
    bool $trim = true,
    bool $emptyAsNull = true,
    ?int $maxLength = null,
    string $fieldName = 'Ce champ'
): ?string {
    if ($value === null) {
        return null;
    }

    if ($trim) {
        $value = trim($value);
    }

    if ($emptyAsNull && $value === '') {
        return null;
    }

    if ($maxLength !== null && mb_strlen($value) > $maxLength) {
        throw new InvalidArgumentException(
            "$fieldName ne peut pas dépasser $maxLength caractères."
        );
    }

    return $value;
}


/**
 * Normalize a positive integer by validating its format.
 * @param int|string $value The value to normalize
 * @return int The normalized positive integer
 * @throws InvalidArgumentException If the value is not a valid positive integer
 */
function normalizePositiveInt(int|string $value): int {
    $value = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if ($value === false) {
        throw new InvalidArgumentException('Nombre entier invalide.');
    }

    return $value;
}
