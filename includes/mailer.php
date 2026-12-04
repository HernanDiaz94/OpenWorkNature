<?php
declare(strict_types=1);

/**
 * Cliente SMTP minimo, sin dependencias.
 * Entrega por el servidor del hosting (587 + STARTTLS + AUTH LOGIN),
 * que es lo que exige Gmail para no marcar el mensaje como spam.
 *
 * Uso:  $r = own_smtp_send($cfg, $to, $asunto, $html, $replyTo);
 *       if (!$r['ok']) { error_log($r['error']); }
 */
function own_smtp_send_once(array $cfg, $to, string $subject, string $htmlBody, string $replyTo = '', string $replyName = '', $textBody = null, $bcc = []): array
{
    // Acepta un string con comas o un array de direcciones.
    if (is_string($to)) {
        $to = preg_split('/[\s,;]+/', $to, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
    $to = array_values(array_unique(array_filter(array_map('trim', (array) $to), 'strlen')));
    // Copias ocultas: van solo en el sobre (RCPT TO), nunca en los encabezados.
    if (is_string($bcc)) {
        $bcc = preg_split('/[\s,;]+/', $bcc, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }
    $bcc = array_values(array_unique(array_filter(array_map('trim', (array) $bcc), 'strlen')));

    $host = trim((string) ($cfg['host'] ?? ''));
    $port = (int) ($cfg['port'] ?? 587);
    $user = (string) ($cfg['user'] ?? '');
    $pass = (string) ($cfg['pass'] ?? '');
    $from = trim((string) ($cfg['from'] ?? ''));
    $fromName = trim((string) ($cfg['from_name'] ?? ''));
    $secure = strtolower((string) ($cfg['secure'] ?? 'tls'));

    if ($host === '' || $user === '' || $pass === '' || $from === '') {
        return ['ok' => false, 'error' => 'SMTP sin configurar: falta host, user, pass o from en includes/mail_config.php'];
    }
    if ($to === []) {
        return ['ok' => false, 'error' => 'sin destinatarios configurados'];
    }
    foreach (array_merge($to, $bcc) as $dest) {
        if (!filter_var($dest, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'destinatario invalido: ' . $dest];
        }
    }
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'direccion de correo invalida (from)'];
    }
    // Evita inyeccion de cabeceras por cualquier via.
    if (preg_match('/[\r\n]/', implode(',', $to) . implode(',', $bcc) . $from . $subject . $replyTo . $replyName)) {
        return ['ok' => false, 'error' => 'caracter de salto de linea en cabeceras'];
    }

    $timeout = 20;
    $target = (($secure === 'ssl' ? 'ssl://' : 'tcp://')) . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($target, $errno, $errstr, $timeout);
    if ($fp === false) {
        return ['ok' => false, 'error' => 'no se pudo conectar a ' . $host . ':' . $port . ' (' . $errstr . ' ' . $errno . ')'];
    }
    stream_set_timeout($fp, $timeout);

    $reply = static function () use ($fp): array {
        $code = 0;
        $text = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $line = rtrim($line, "\r\n");
            $text .= $line . ' | ';
            if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
                $code = (int) $m[1];
                if ($m[2] === ' ') {
                    break;
                }
            } else {
                break;
            }
        }
        return [$code, rtrim($text, ' |')];
    };
    $cmd = static function (string $c) use ($fp): bool {
        return @fwrite($fp, $c . "\r\n") !== false;
    };
    $fail = static function (string $step, int $code, string $text) use ($fp): array {
        @fclose($fp);
        return ['ok' => false, 'error' => $step . ': [' . $code . '] ' . $text];
    };

    [$code, $text] = $reply();
    if ($code !== 220) {
        return $fail('saludo del servidor', $code, $text);
    }

    $helo = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $cmd('EHLO ' . $helo);
    [$code, $text] = $reply();
    if ($code !== 250) {
        return $fail('EHLO', $code, $text);
    }

    if ($secure === 'tls') {
        $cmd('STARTTLS');
        [$code, $text] = $reply();
        if ($code !== 220) {
            return $fail('STARTTLS', $code, $text);
        }
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            return $fail('negociacion TLS', 0, 'stream_socket_enable_crypto fallo');
        }
        // Obligatorio repetir EHLO sobre el canal cifrado.
        $cmd('EHLO ' . $helo);
        [$code, $text] = $reply();
        if ($code !== 250) {
            return $fail('EHLO post-TLS', $code, $text);
        }
    }

    $cmd('AUTH LOGIN');
    [$code, $text] = $reply();
    if ($code !== 334) {
        return $fail('AUTH LOGIN', $code, $text);
    }
    $cmd(base64_encode($user));
    [$code, $text] = $reply();
    if ($code !== 334) {
        return $fail('usuario SMTP', $code, $text);
    }
    $cmd(base64_encode($pass));
    [$code, $text] = $reply();
    if ($code !== 235) {
        return $fail('contrasena SMTP', $code, $text);
    }

    $cmd('MAIL FROM:<' . $from . '>');
    [$code, $text] = $reply();
    if ($code !== 250) {
        return $fail('MAIL FROM', $code, $text);
    }
    foreach (array_merge($to, $bcc) as $dest) {
        $cmd('RCPT TO:<' . $dest . '>');
        [$code, $text] = $reply();
        if ($code !== 250 && $code !== 251) {
            return $fail('RCPT TO rechazado (' . $dest . ')', $code, $text);
        }
    }
    $cmd('DATA');
    [$code, $text] = $reply();
    if ($code !== 354) {
        return $fail('DATA', $code, $text);
    }

    $encoded = static function (string $value): string {
        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    };
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
    $boundary = 'own_' . bin2hex(random_bytes(10));
    // Si no viene version texto, se deriva del HTML para no enviar solo-HTML.
    if (!is_string($textBody) || trim($textBody) === '') {
        $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</div>', '</tr>'], "\n", $htmlBody)));
    }
    $headers = [
        'Date: ' . date('r'),
        'From: ' . ($fromName !== '' ? $encoded($fromName) . ' ' : '') . '<' . $from . '>',
        'To: ' . implode(', ', array_map(static function (string $a): string { return '<' . $a . '>'; }, $to)),
        'Subject: ' . $encoded($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . ($replyName !== '' ? $encoded($replyName) . ' ' : '') . '<' . $replyTo . '>';
    }
    $parts = [
        '--' . $boundary,
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        chunk_split(base64_encode($textBody), 76, "\r\n"),
        '--' . $boundary,
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        chunk_split(base64_encode($htmlBody), 76, "\r\n"),
        '--' . $boundary . '--',
    ];
    $message = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $parts);
    $cmd($message . "\r\n.");
    [$code, $text] = $reply();
    if ($code !== 250) {
        return $fail('envio del mensaje', $code, $text);
    }
    $cmd('QUIT');
    $reply();
    @fclose($fp);

    return ['ok' => true, 'error' => ''];
}

/**
 * El servidor del hosting corta el handshake TLS de forma intermitente.
 * Se reintenta con espera creciente para no perder el mensaje del cliente.
 */
function own_smtp_send(array $cfg, $to, string $subject, string $htmlBody, string $replyTo = '', string $replyName = '', $textBody = null, $bcc = []): array
{
    $intentos = [0, 1500000, 4000000];
    $result = null;
    foreach ($intentos as $i => $espera) {
        if ($i > 0) {
            usleep($espera);
        }
        $result = own_smtp_send_once($cfg, $to, $subject, $htmlBody, $replyTo, $replyName, $textBody, $bcc);
        if ($result['ok']) {
            return $result;
        }
        error_log('OWN contact: intento SMTP ' . ($i + 1) . ' fallo -> ' . $result['error']);
        // Solo se reintenta si el fallo fue de transporte, no de datos invalidos.
        $perm = (bool) preg_match('/invalida|inv(alido|lidos)|sin destinatarios|salto de linea|sin configurar/', $result['error']);
        if ($perm) {
            break;
        }
    }
    return $result;
}
