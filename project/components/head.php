<?php

use function App\services\escape;
use function App\services\translate;

/**
 * @var bool $language Defined in header.php
 * @var bool $pageTitle Defined in views pages
 */

require_once __DIR__ . '/../src/init.php';
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? escape(translate($pageTitle)) . ' - Gatherly' : 'Gatherly' ?></title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <link rel="icon" type="image/svg+xml" href="/assets/images/logo/Gatherly-Icon.svg">
    <script src="/assets/js/burger-menu.js" defer></script>
    <script src="/assets/js/main.js" defer></script>
</head>
