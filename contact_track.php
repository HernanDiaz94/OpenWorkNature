<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/includes/request_guard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

if (!own_is_same_origin()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

if (own_rate_limited('contact_track', 30, 3600)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'rate_limited']);
    exit;
}

$file = __DIR__ . '/data/contact_clicks.txt';
$dir = dirname($file);

if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
}

$fp = @fopen($file, 'c+');
if ($fp === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'storage_unavailable']);
    exit;
}

try {
    if (!flock($fp, LOCK_EX)) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'lock_failed']);
        exit;
    }

    $raw = stream_get_contents($fp);
    $count = is_string($raw) && trim($raw) !== '' ? (int) trim($raw) : 0;
    if ($count < 0) {
        $count = 0;
    }
    $count++;

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, (string) $count);
    fflush($fp);
    flock($fp, LOCK_UN);

    echo json_encode(['ok' => true, 'count' => $count]);
} finally {
    fclose($fp);
}
