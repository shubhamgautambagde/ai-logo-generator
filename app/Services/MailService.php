<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Settings;

/**
 * Mail gateway. Default driver 'log' writes messages to storage/logs/mail.log so
 * the flow (reset tokens, notifications) works without an SMTP account.
 * Switches to PHP mail() only when the owner configures driver=mail; no external
 * third-party service is contacted automatically.
 */
class MailService
{
    public static function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $driver = (string)Settings::get('mail.driver', 'log');
        $fromName = Settings::get('mail.from_name', 'AI Logo Generator');
        $from = Settings::get('mail.from', 'no-reply@logo.example.test');

        if ($driver === 'mail') {
            $head = "From: {$fromName} <{$from}>\r\n";
            $head .= "Content-Type: text/plain; charset=UTF-8\r\n";
            foreach ($headers as $k => $v) {
                $head .= "{$k}: {$v}\r\n";
            }
            return (bool)mail($to, $subject, $body, $head);
        }

        $dir = APP_ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $entry = sprintf(
            "[%s] to=%s subject=%s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            str_repeat('-', 40),
            $body
        );
        return (bool)file_put_contents($dir . '/mail.log', $entry, FILE_APPEND);
    }
}
