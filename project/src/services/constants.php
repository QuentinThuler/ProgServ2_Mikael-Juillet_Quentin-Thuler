<?php

const IMAGE_UPLOAD_ENABLED = true;

// Maximum allowed image size: 2 MB
const MAX_IMAGE_SIZE = 2 * 1024 * 1024;

const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

const IMAGE_STORAGE_DIR = __DIR__ . '/../../public/assets/images/';

enum ImageDirectory: string {
    case USERS = 'users';
    case EVENTS = 'events';
}
