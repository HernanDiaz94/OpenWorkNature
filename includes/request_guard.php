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
