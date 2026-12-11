<?php

/**
 * @var bool $isConnected Defined in src/init.php
 * @var bool $isAdmin     Defined in src/init.php
 * @var string $language  Is used in head.php
 */

use function App\services\escape;
use function App\services\translate;

require_once __DIR__ . '/../src/init.php';

$frUrl = '?' . http_build_query(array_merge($_GET, ['lang' => 'fr']));
$enUrl = '?' . http_build_query(array_merge($_GET, ['lang' => 'en']));
?>

<header class="site-header">
    <a href="/index.php" class="site-logo">
        <img src="/assets/images/logo/Green-Heart-Logo.svg" alt="Gatherly Heart Logo">
    </a>

    <button
        type="button"
        class="burger-btn"
        aria-label="<?= escape(translate('Ouvrir le menu')) ?>"
        aria-expanded="false"
        aria-controls="primary-nav">
        <span class="burger-line" aria-hidden="true"></span>
        <span class="burger-line" aria-hidden="true"></span>
        <span class="burger-line" aria-hidden="true"></span>
    </button>

    <div class="nav-backdrop" data-nav-backdrop hidden></div>

    <nav id="primary-nav" aria-label="Principale" class="nav">
        <a href="/index.php"><?= escape(translate('Accueil')) ?></a>

        <?php if ($isConnected): ?>
            <a href="/account/registrations.php"><?= escape(translate('Mes inscriptions')) ?></a>
            <a href="/user/show.php"><?= escape(translate('Détails du profil')) ?></a>
            <a href="/account/logout.php"><?= escape(translate('Déconnexion')) ?></a>
        <?php else: ?>
            <div class="auth-actions">
                <a href="/account/login.php" class="btn-pill btn-pill--login"><?= escape(translate('Se connecter')) ?></a>
                <a href="/account/signup.php" class="btn-pill btn-pill--signup"><?= escape(translate('S\'inscrire')) ?></a>
            </div>
        <?php endif; ?>

        <div class="lang-switcher" role="group" aria-label="Language">
            <a href="<?= escape($frUrl) ?>" <?= $language === 'fr' ? 'aria-current="true"' : '' ?>>FR</a>
            <a href="<?= escape($enUrl) ?>" <?= $language === 'en' ? 'aria-current="true"' : '' ?>>EN</a>
        </div>
    </nav>
</header>
