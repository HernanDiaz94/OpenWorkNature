<?php
declare(strict_types=1);

function own_rate_limited(string $bucket, int $max, int $windowSeconds): bool
{
    $dir = dirname(__DIR__) . '/data/ratelimit';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return true;
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === '') {
        $ip = '0';
    }

    $path = $dir . '/' . hash('sha256', $bucket . '|' . $ip);
    $now = time();
    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return true;
    }

    $limited = true;
    try {
        if (!flock($fp, LOCK_EX)) {
            return true;
        }

        $raw = stream_get_contents($fp);
        $stamps = [];
        if (is_string($raw) && trim($raw) !== '') {
            foreach (preg_split('/\s+/', trim($raw)) as $part) {
                if ($part === '') {
                    continue;
                }
                $ts = (int) $part;
                if ($ts > ($now - $windowSeconds)) {
                    $stamps[] = $ts;
                }
            }
        }

        if (count($stamps) < $max) {
            $stamps[] = $now;
            $limited = false;
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, implode("\n", $stamps));
        fflush($fp);
        flock($fp, LOCK_UN);
    } finally {
        fclose($fp);
    }

    return $limited;
}

/**
 * Comprueba que el pedido venga del propio sitio (Origin/Referer).
 * Lo usa contact_track.php antes de contar un clic.
 */
function own_is_same_origin(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    if (!is_string($host) || $host === '') {
        return false;
    }

    $candidates = [];
    if (!empty($_SERVER['HTTP_ORIGIN'])) {
        $candidates[] = (string) $_SERVER['HTTP_ORIGIN'];
    }
    if (!empty($_SERVER['HTTP_REFERER'])) {
        $candidates[] = (string) $_SERVER['HTTP_REFERER'];
    }

    foreach ($candidates as $value) {
        $parsedHost = parse_url($value, PHP_URL_HOST);
        if (is_string($parsedHost) && strtolower($parsedHost) === $host) {
            return true;
        }
    }

    return false;
}

/**
 * Incrementa un contador entero guardado en data/<nombre>.txt.
 * Escritura atomica con flock; devuelve el nuevo valor o null si no pudo.
 */
function own_bump_counter(string $name): ?int
{
    $name = preg_replace('/[^a-z0-9_]/i', '', $name);
    if (!is_string($name) || $name === '') {
        return null;
    }

    $dir = dirname(__DIR__) . '/data';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }

    $fp = @fopen($dir . '/' . $name . '.txt', 'c+');
    if ($fp === false) {
        return null;
    }

    $total = null;
    try {
        if (!flock($fp, LOCK_EX)) {
            return null;
        }
        $raw = stream_get_contents($fp);
        $total = is_string($raw) && trim($raw) !== '' ? (int) trim($raw) : 0;
        if ($total < 0) {
            $total = 0;
        }
        $total++;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string) $total);
        fflush($fp);
        flock($fp, LOCK_UN);
    } finally {
        fclose($fp);
    }

    return $total;
}
