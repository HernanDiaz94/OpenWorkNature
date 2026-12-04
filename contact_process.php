<?php
session_start();

// El hosting corre PHP en UTC; sin esto el aviso del formulario llegaba
// con tres horas de mas (18:20 en vez de 15:20 hora de Argentina).
date_default_timezone_set('America/Argentina/Catamarca');

require_once __DIR__ . '/includes/request_guard.php';

// mbstring no siempre esta activo en el hosting. Si falta, se usan
// equivalentes con PCRE para no morir con un fatal antes de enviar.
if (!function_exists('mb_check_encoding')) {
    function mb_check_encoding(string $text, string $encoding = 'UTF-8'): bool
    {
        return $encoding === 'UTF-8' ? preg_match('//u', $text) === 1 : true;
    }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $text, string $encoding = 'UTF-8'): int
    {
        $count = preg_match_all('/./us', $text);
        return $count === false ? strlen($text) : $count;
    }
}

/**
 * Respuesta unificada. El AJAX (contact.js) pide JSON y comprueba ok;
 * sin JS se mantiene la redireccion clasica con el mensaje en la URL.
 */
function own_respond(bool $isAjax, bool $ok, string $message, string $type = 'danger', int $status = 0, array $extra = []): void
{
    if ($isAjax) {
        if ($status === 0) {
            $status = $ok ? 200 : 422;
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $safeType = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'danger';
    header('Location: contacto.php?m=' . rawurlencode(base64_encode($message)) . '&c=' . rawurlencode(base64_encode($safeType)));
    exit;
}

function own_new_token(): string
{
    $_SESSION['contact_csrf_token'] = bin2hex(random_bytes(32));
    return (string) $_SESSION['contact_csrf_token'];
}

$isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || strpos(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json') !== false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    own_respond($isAjax, false, 'Solicitud invalida.', 'danger', 405);
}

$postedToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
$sessionToken = isset($_SESSION['contact_csrf_token']) ? (string) $_SESSION['contact_csrf_token'] : '';
if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    own_respond($isAjax, false, 'La sesion expiro. Recarga la pagina e intenta nuevamente.', 'danger', 419);
}

$honeypot = trim((string) ($_POST['own_hp'] ?? ''));
if ($honeypot !== '') {
    // Bot: se responde exito para no darle senales, sin enviar nada.
    // Contador de envios confirmados: suma solo cuando el SMTP acepto el mensaje.
own_bump_counter('contact_submissions');

own_respond($isAjax, true, 'Muchas gracias por contactarte con OWN. A la brevedad nos pondremos en contacto.', 'success', 200, ['csrf' => own_new_token()]);
}

if (own_rate_limited('contact', 5, 3600)) {
    own_respond($isAjax, false, 'Recibimos varios envios en poco tiempo. Espera unos minutos e intenta nuevamente.', 'warning', 429);
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

$name = str_replace(["\r", "\n"], ' ', $name);
$email = str_replace(["\r", "\n"], '', $email);
$subject = str_replace(["\r", "\n"], ' ', $subject);

if ($name === '' || $email === '' || $subject === '' || $message === '') {
    own_respond($isAjax, false, 'Completa todos los campos del formulario.', 'danger', 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    own_respond($isAjax, false, 'El correo electronico ingresado no es valido.', 'danger', 422);
}
if (!mb_check_encoding($name . $email . $subject . $message, 'UTF-8')) {
    own_respond($isAjax, false, 'El texto contiene caracteres no validos.', 'danger', 422);
}
if (mb_strlen($name) > 100 || mb_strlen($email) > 254 || mb_strlen($subject) > 150 || mb_strlen($message) > 5000) {
    own_respond($isAjax, false, 'Uno o mas campos superan el tamano permitido.', 'danger', 422);
}

$configPath = __DIR__ . '/includes/mail_config.php';
$config = is_file($configPath) ? include $configPath : [];
if (!is_array($config) || empty($config['to'])) {
    error_log('OWN contact: falta includes/mail_config.php o la clave to');
    own_respond($isAjax, false, 'El formulario no esta configurado. Escribinos a info@openwork-nature.com.', 'danger', 500);
}

require_once __DIR__ . '/includes/mailer.php';

require_once __DIR__ . '/includes/mail_template.php';

$template = own_mail_render([
    'name'    => $name,
    'email'   => $email,
    'subject' => $subject,
    'message' => $message,
    'ip'      => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    'date'    => date('d/m/Y H:i'),
]);

$result = own_smtp_send(
    $config,
    $config['to'],
    $template['subject'],
    $template['html'],
    $email,
    $name,
    $template['text']
);

if (!$result['ok']) {
    error_log('OWN contact: fallo el envio SMTP -> ' . $result['error']);
    own_respond(
        $isAjax,
        false,
        'No pudimos enviar el mensaje. Intenta nuevamente en unos minutos o escribinos a info@openwork-nature.com.',
        'danger',
        500
    );
}

own_respond($isAjax, true, 'Muchas gracias por contactarte con OWN. A la brevedad nos pondremos en contacto.', 'success', 200, ['csrf' => own_new_token()]);
