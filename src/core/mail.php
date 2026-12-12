<?php
declare(strict_types=1);

/**
 * Plain-text email through SMTP with TLS (Gmail by default: smtp.gmail.com, port 465, an app password).
 * Settings are smtp_* in config/config.local.php. Without them mail_configured() is false and nothing is sent.
 */

function mail_configured(): bool {
    return config('smtp_user') !== '' && config('smtp_pass') !== '';
}

/** Sends one message. Returns false when email is not set up or the server refused it; the reason goes to the error log. */
function send_mail(string $to, string $subject, string $body): bool {
    if (!mail_configured() || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $host = (string)config('smtp_host');
    $port = (int)config('smtp_port');
    $user = (string)config('smtp_user');
    $errno = 0;
    $errstr = '';
    $prefix = $port === 465 ? 'ssl://' : 'tcp://';
    $smtp = @stream_socket_client($prefix . $host . ':' . $port, $errno, $errstr, 15);
    if (!$smtp) {
        error_log("ParkWise mail: cannot connect to $host:$port ($errstr)");
        return false;
    }
    stream_set_timeout($smtp, 15);
    // Reads a reply (possibly several lines) and checks its status code.
    $expect = static function (string $codes) use ($smtp): bool {
        $reply = '';
        while (($line = fgets($smtp, 1024)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        if (!in_array(substr($reply, 0, 3), explode(',', $codes), true)) {
            error_log('ParkWise mail: unexpected reply ' . trim($reply));
            return false;
        }
        return true;
    };
    $send = static function (string $line) use ($smtp): void {
        fwrite($smtp, $line . "\r\n");
    };
    $ok = $expect('220');
    if ($ok) { $send('EHLO parkwise.local'); $ok = $expect('250'); }
    if ($ok && $port !== 465) {
        $send('STARTTLS');
        $ok = $expect('220') && stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($ok) { $send('EHLO parkwise.local'); $ok = $expect('250'); }
    }
    if ($ok) { $send('AUTH LOGIN'); $ok = $expect('334'); }
    if ($ok) { $send(base64_encode($user)); $ok = $expect('334'); }
    if ($ok) { $send(base64_encode((string)config('smtp_pass'))); $ok = $expect('235'); }
    if ($ok) { $send("MAIL FROM:<$user>"); $ok = $expect('250'); }
    if ($ok) { $send("RCPT TO:<$to>"); $ok = $expect('250,251'); }
    if ($ok) { $send('DATA'); $ok = $expect('354'); }
    if ($ok) {
        $name = (string)config('mail_from_name');
        $headers = [
            'From: =?UTF-8?B?' . base64_encode($name) . "?= <$user>",
            "To: <$to>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@parkwise.local>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        // A line starting with a dot would end the message early; base64 never starts a line with one.
        $send(implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n")) . "\r\n.");
        $ok = $expect('250');
    }
    $send('QUIT');
    fclose($smtp);
    return $ok;
}
