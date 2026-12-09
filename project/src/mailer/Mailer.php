<?php

namespace App\mailer;

use Exception;
use PHPMailer\PHPMailer\PHPMailer;

class Mailer {
    private PHPMailer $connection;

    public function __construct() {
        $MAIL_CONFIGURATION_FILE = __DIR__ . '/../../config/mail.ini';

        // Documentation : https://www.php.net/manual/fr/function.parse-ini-file.php
        $config = parse_ini_file($MAIL_CONFIGURATION_FILE, true);

        if (!$config) {
            throw new Exception("Erreur lors de la lecture du fichier de configuration : " . $MAIL_CONFIGURATION_FILE);
        }

        $host = $config['host'];
        $port = $config['port'];
        $authentication = $config['authentication'];
        $username = $config['username'];
        $password = $config['password'];
        $fromEmail = $config['from_email'];
        $fromName = $config['from_name'];

        $this->connection = new PHPMailer(true);

        $this->connection->isSMTP();
        $this->connection->Host = $host;
        $this->connection->Port = $port;
        $this->connection->SMTPAuth = $authentication;
        if ($authentication) {
            $this->connection->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $this->connection->Username = $username;
            $this->connection->Password = $password;
        }
        $this->connection->CharSet = "UTF-8";
        $this->connection->Encoding = "base64";

        $this->connection->setFrom($fromEmail, $fromName);
    }

    public function send(
        string $to,
        string $subject,
        string $body,
        ?string $altBody = null,
        bool $isHtml = true
    ): void {
        $this->connection->addAddress($to);
        $this->connection->isHTML($isHtml);
        $this->connection->Subject = $subject;
        $this->connection->Body = $body;
        $this->connection->AltBody = $altBody;

        $this->connection->send();
        error_log("Email send to " . $to);
    }
}
