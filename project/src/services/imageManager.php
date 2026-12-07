<?php

/**
 * Validate an uploaded image before processing it.
 *
 * @param array $imageFile Uploaded file data from $_FILES.
 * @return void
 * @throws InvalidArgumentException
 */
function imageChecker($imageFile): void {

    // Check whether the upload error field exists
    if (!isset($imageFile) || !isset($imageFile['error'])) {
        throw new InvalidArgumentException("Fichier téléversé invalide.");
    }

    // Check whether the upload was successful
    if ($imageFile['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => "L'image dépasse upload_max_filesize.",
            UPLOAD_ERR_FORM_SIZE => "L'image dépasse la taille maximale du formulaire.",
            UPLOAD_ERR_PARTIAL => "L'image a été partiellement téléversée.",
            UPLOAD_ERR_NO_FILE => "Aucune image n'a été sélectionnée.",
            UPLOAD_ERR_NO_TMP_DIR => "Le dossier temporaire est introuvable.",
            UPLOAD_ERR_CANT_WRITE => "Impossible d'écrire l'image sur le disque.",
            UPLOAD_ERR_EXTENSION => "Une extension PHP a interrompu le téléversement."
        ];

        $message = $errors[$imageFile['error']]
            ?? "Erreur de téléversement inconnue.";

        throw new InvalidArgumentException(
            $message . " Code : " . $imageFile['error']
        );
    }

    // Check whether the temporary file exists and is valid
    if (!isset($imageFile['tmp_name']) || !is_uploaded_file($imageFile['tmp_name'])) {
        throw new InvalidArgumentException("Fichier téléversé invalide.");
    }

    $realSize = filesize($imageFile['tmp_name']);
    // Check whether the image size is valid
    if ($realSize === false || $realSize <= 0 || $realSize > MAX_IMAGE_SIZE) {
        throw new InvalidArgumentException("L'image est vide ou dépasse la taille maximale autorisée.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    // Check whether the MIME type is allowed
    $mimeType = $finfo->file($imageFile['tmp_name']);
    if ($mimeType === false || !isset(ALLOWED_IMAGE_TYPES[$mimeType])) {
        throw new InvalidArgumentException("L'image doit être au format JPEG, PNG ou WebP.");
    }

    $imageInfo = getimagesize($imageFile['tmp_name']);
    // Check whether the uploaded file is a valid image
    if ($imageInfo === false) {
        throw new InvalidArgumentException("Le fichier fourni n'est pas une image valide.");
    }
}

function createImageDirectory(ImageDirectory $subDirectory): string {
    // Define the storage directory
    $directory = IMAGE_STORAGE_DIR . $subDirectory->value;

    // Create the directory if it does not exist
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException("Unable to create directory.");
        }
    }

    return $directory;
}

function generateImageName(string $mimeType): string {
    // Get the extension associated with the MIME type
    $extension = ALLOWED_IMAGE_TYPES[$mimeType];

    // Generate a cryptographically secure random filename
    return bin2hex(random_bytes(16)) . '.' . $extension;
}


function saveImage(array $imageFile, ImageDirectory $subDirectory): string {

    // Validate the uploaded image
    imageChecker($imageFile);

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($imageFile['tmp_name']);

    // Create the destination directory
    $directory = createImageDirectory($subDirectory);

    // Generate a unique filename
    $filename = generateImageName($mimeType);

    // Define the final image path
    $destination = $directory . '/' . $filename;

    // Move the uploaded image to the destination
    if (!move_uploaded_file($imageFile['tmp_name'], $destination)) {
        throw new RuntimeException("Unable to save image.");
    }

    return '/assets/images/' . $subDirectory->value . '/' . $filename;
}

function deleteImage(string $filePath): void {
    if (!is_file($filePath)) {
        return;
    }

    if (!unlink($filePath)) {
        throw new RuntimeException("Unable to delete image.");
    }
}
