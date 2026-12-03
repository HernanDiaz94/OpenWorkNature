<?php
session_start();

function redirect_with_message($message, $type = 'danger') {
    $safeType = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'danger';
    header('Location: contact.php?m=' . rawurlencode(base64_encode($message)) . '&c=' . rawurlencode(base64_encode($safeType)));
    exit;
}

require_once __DIR__ . '/includes/request_guard.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with_message('Solicitud inválida.', 'danger');
}

$postedToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
$sessionToken = isset($_SESSION['contact_csrf_token']) ? (string) $_SESSION['contact_csrf_token'] : '';
if ($postedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    redirect_with_message('No se pudo validar el formulario. Por favor, recargá la página e intentá nuevamente.', 'danger');
}

$honeypot = trim((string) ($_POST['own_hp'] ?? ''));
if ($honeypot !== '') {
    unset($_SESSION['contact_csrf_token']);
    redirect_with_message('Muchas gracias por contactarse con OWN. A la brevedad nos pondremos en contacto con usted. Saludos.', 'success');
}

if (own_rate_limited('contact', 5, 3600)) {
    redirect_with_message('Recibimos varios envíos en poco tiempo. Por favor, espere unos minutos e intente nuevamente.', 'warning');
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

$name = str_replace(["\r", "\n"], ' ', $name);
$email = str_replace(["\r", "\n"], '', $email);
$subject = str_replace(["\r", "\n"], ' ', $subject);

if ($name === '' || $email === '' || $subject === '' || $message === '') {
    redirect_with_message('Por favor, completá todos los campos del formulario.', 'danger');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('El correo electrónico ingresado no es válido.', 'danger');
}

if (mb_strlen($name) > 100 || mb_strlen($email) > 254 || mb_strlen($subject) > 150 || mb_strlen($message) > 5000) {
    redirect_with_message('Uno o más campos superan el tamaño permitido.', 'danger');
}

$to = 'gonzalo.morales@openwork-nature.com';
$mailSubject = 'Contacto web OWN: ' . $subject;

$body = "<b>Mensaje de:</b> " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "<br/>"
    . "<b>Email:</b> " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . "<br/>"
    . "<b>Asunto:</b> " . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "<br/><br/>"
    . "<b>Mensaje:</b><br/>" . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

$headers = [];
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'Content-type: text/html; charset=UTF-8';
$headers[] = 'From: OWN Web <no-reply@ownconsultoria.com>';
$headers[] = 'Reply-To: ' . $email;
$headers[] = 'X-Mailer: PHP/' . phpversion();

$success = @mail($to, '=?UTF-8?B?' . base64_encode($mailSubject) . '?=', $body, implode("\r\n", $headers));

unset($_SESSION['contact_csrf_token']);

if (!$success) {
    redirect_with_message('Ocurrió un error al enviar el mensaje. Por favor, intentelo nuevamente. Gracias y disculpe las molestias.', 'danger');
}

redirect_with_message('Muchas gracias por contactarse con OWN. A la brevedad nos pondremos en contacto con usted. Saludos.', 'success');
