<?php
/**
 * Minimal SMTP mailer (no external dependency). Reads SMTP settings from the
 * settings table so the admin can change them without editing files.
 * Supports plain and TLS/SSL connections and HTML bodies.
 *
 * For production volume you may swap this for PHPMailer, but this class keeps
 * the platform dependency-free as required.
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\Setting;

final class Mailer
{
    /**
     * Send an HTML email. Returns [ok, message].
     * @return array{0:bool,1:string}
     */
    public static function send(string $toEmail, string $toName, string $subject, string $htmlBody): array
    {
        $host = (string) Setting::get('smtp_host', '');
        $port = (int) Setting::get('smtp_port', 587);
        $user = (string) Setting::get('smtp_user', '');
        $pass = (string) Setting::get('smtp_pass', '');
        $secure = (string) Setting::get('smtp_secure', 'tls'); // tls | ssl | none
        $fromEmail = (string) Setting::get('mail_from_email', $user);
        $fromName = (string) Setting::get('mail_from_name', Setting::get('site_name', 'S.M.'));

        if ($host === '' || $fromEmail === '') {
            logger("Mail not sent to {$toEmail}: SMTP not configured.", 'warning');
            return [false, 'SMTP is not configured.'];
        }

        $transport = $secure === 'ssl' ? "ssl://{$host}" : $host;
        $errno = 0;
        $errstr = '';
        $context = stream_context_create();
        $fp = @stream_socket_client("{$transport}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!$fp) {
            logger("SMTP connect failed: {$errstr} ({$errno})", 'error');
            return [false, "SMTP connection failed: {$errstr}"];
        }

        $read = static function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };
        $write = static function (string $cmd) use ($fp): void {
            fwrite($fp, $cmd . "\r\n");
        };

        try {
            $read();
            $write('EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
            $read();

            if ($secure === 'tls') {
                $write('STARTTLS');
                $read();
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT)) {
                    fclose($fp);
                    return [false, 'Failed to start TLS.'];
                }
                $write('EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
                $read();
            }

            if ($user !== '') {
                $write('AUTH LOGIN');
                $read();
                $write(base64_encode($user));
                $read();
                $write(base64_encode($pass));
                $auth = $read();
                if (!str_starts_with(trim($auth), '235')) {
                    fclose($fp);
                    return [false, 'SMTP authentication failed.'];
                }
            }

            $write('MAIL FROM:<' . $fromEmail . '>');
            $read();
            $write('RCPT TO:<' . $toEmail . '>');
            $read();
            $write('DATA');
            $read();

            $headers = [
                'From: ' . self::encodeHeader($fromName) . " <{$fromEmail}>",
                'To: ' . self::encodeHeader($toName) . " <{$toEmail}>",
                'Subject: ' . self::encodeHeader($subject),
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'Date: ' . date('r'),
            ];
            $body = chunk_split(base64_encode($htmlBody));
            $write(implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.");
            $final = $read();

            $write('QUIT');
            fclose($fp);

            if (str_starts_with(trim($final), '250')) {
                return [true, 'Email sent.'];
            }
            return [false, 'SMTP server rejected the message: ' . trim($final)];
        } catch (\Throwable $e) {
            if (is_resource($fp)) {
                fclose($fp);
            }
            logger('Mail error: ' . $e->getMessage(), 'error');
            return [false, $e->getMessage()];
        }
    }

    private static function encodeHeader(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }
}
