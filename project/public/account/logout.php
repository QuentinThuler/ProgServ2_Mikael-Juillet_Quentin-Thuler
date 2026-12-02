<?php

require_once __DIR__ . '/../../src/init.php';

use function App\services\escape;
use function App\services\translate;

/* 
* Allow to validate a connection (email_temp session only)
*/

$errors = [];
$pageTitle = escape(translate('Déconnexion'));

if (!$isConnected) {
    header('Location: /account/login.php');
    exit;
}

$_SESSION = [];
session_destroy();
header('Location: /index.php');
exit;

?>
