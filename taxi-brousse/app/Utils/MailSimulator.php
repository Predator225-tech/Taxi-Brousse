<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Simulateur d'envoi d'e-mails pour l'environnement local :
 * écrit chaque message dans app/log/mail.log.
 */
class MailSimulator
{
    public static function send(string $to, string $subject, string $body): void
    {
        $logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        $logFile = $logDir . DIRECTORY_SEPARATOR . 'mail.log';
        $entry = '[' . date('Y-m-d H:i:s') . '] TO: ' . $to
            . ' | SUBJECT: ' . $subject
            . ' | BODY: ' . $body . PHP_EOL;

        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }
}

