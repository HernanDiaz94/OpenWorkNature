<?php
declare(strict_types=1);

/**
 * Arma el aviso del formulario: asunto, version texto y version HTML.
 * El HTML usa tablas e inline styles porque Gmail/Outlook descartan CSS externo.
 * Sin imagenes remotas: un logo externo o un pixel son senal de spam.
 *
 * $data: name, email, subject, message, ip, date
 */
function own_mail_render(array $data): array
{
    $e = static function (string $v): string {
        return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    };
    $name    = (string) ($data['name'] ?? '');
    $email   = (string) ($data['email'] ?? '');
    $subject = (string) ($data['subject'] ?? '');
    $message = (string) ($data['message'] ?? '');
    $ip      = (string) ($data['ip'] ?? '');
    $date    = (string) ($data['date'] ?? date('d/m/Y H:i'));

    $titulo = 'Nuevo mensaje de ' . $name;
    $asunto = 'Contacto web: ' . $subject;

    $sep = str_repeat('-', 44);
    $text = "Nuevo mensaje desde ownconsultoria.com\r\n"
        . $sep . "\r\n"
        . 'Nombre : ' . $name . "\r\n"
        . 'Email  : ' . $email . "\r\n"
        . 'Asunto : ' . $subject . "\r\n"
        . 'Fecha  : ' . $date . "\r\n"
        . $sep . "\r\n\r\n"
        . $message . "\r\n\r\n"
        . 'Responder a este correo contesta a ' . $name . '.' . "\r\n";

    $fila = static function (string $etiqueta, string $valor) use ($e): string {
        return '<tr>'
            . '<td style="padding:9px 0;border-bottom:1px solid #e3ebf3;font:600 12px/1.4 Arial,Helvetica,sans-serif;color:#6b7c93;text-transform:uppercase;letter-spacing:.4px;width:96px;vertical-align:top;">' . $e($etiqueta) . '</td>'
            . '<td style="padding:9px 0 9px 14px;border-bottom:1px solid #e3ebf3;font:400 15px/1.5 Arial,Helvetica,sans-serif;color:#1c355d;vertical-align:top;">' . $valor . '</td>'
            . '</tr>';
    };

    $html = '<!doctype html><html lang="es"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . $e($asunto) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#eef3f9;">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;">'
        . $e($name . ' te escribió: ' . $subject)
        . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eef3f9;padding:24px 12px;">'
        . '<tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #d9e3ef;border-radius:6px;overflow:hidden;">'
        . '<tr><td style="background:#1f3f6e;padding:22px 28px;">'
        . '<div style="font:700 21px/1.2 Arial,Helvetica,sans-serif;color:#ffffff;letter-spacing:.3px;">OWN Consultoría</div>'
        . '<div style="font:400 12px/1.4 Arial,Helvetica,sans-serif;color:#a8c0e2;margin-top:5px;letter-spacing:.6px;text-transform:uppercase;">Gestión ambiental y certificaciones</div>'
        . '</td></tr>'
        . '<tr><td style="height:4px;background:#e9802d;font-size:0;line-height:0;">&nbsp;</td></tr>'
        . '<tr><td style="padding:26px 28px 0 28px;">'
        . '<h1 style="margin:0;font:700 19px/1.35 Arial,Helvetica,sans-serif;color:#1f3f6e;">' . $e($titulo) . '</h1>'
        . '<p style="margin:8px 0 0 0;font:400 14px/1.5 Arial,Helvetica,sans-serif;color:#5b6b80;">Recibiste este mensaje desde el formulario de contacto del sitio web.</p>'
        . '</td></tr>'
        . '<tr><td style="padding:20px 28px 0 28px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
        . $fila('Nombre', $e($name))
        . $fila('Email', '<a href="mailto:' . $e($email) . '" style="color:#2b5ba8;text-decoration:none;">' . $e($email) . '</a>')
        . $fila('Asunto', $e($subject))
        . $fila('Fecha', $e($date))
        . '</table>'
        . '</td></tr>'
        . '<tr><td style="padding:24px 28px 0 28px;">'
        . '<div style="font:600 12px/1.4 Arial,Helvetica,sans-serif;color:#6b7c93;text-transform:uppercase;letter-spacing:.5px;margin-bottom:9px;">Mensaje</div>'
        . '<div style="background:#f8fbff;border-left:3px solid #e9802d;border-radius:0 4px 4px 0;padding:15px 17px;font:400 15px/1.65 Arial,Helvetica,sans-serif;color:#243b5c;">'
        . nl2br($e($message)) . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:24px 28px 4px 28px;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td style="background:#1f3f6e;border-radius:4px;">'
        . '<a href="mailto:' . $e($email) . '?subject=' . $e(rawurlencode('Re: ' . $subject)) . '"'
        . ' style="display:inline-block;padding:12px 22px;font:600 14px/1 Arial,Helvetica,sans-serif;color:#ffffff;text-decoration:none;">Responder a ' . $e($name) . '</a>'
        . '</td></tr></table>'
        . '</td></tr>'
        . '<tr><td style="padding:22px 28px 24px 28px;">'
        . '<div style="border-top:1px solid #e3ebf3;padding-top:15px;font:400 12px/1.6 Arial,Helvetica,sans-serif;color:#8494a8;">'
        . 'Enviado el ' . $e($date) . ' desde ownconsultoria.com'
        . ($ip !== '' ? ' &middot; IP ' . $e($ip) : '')
        . '<br>Responder a este correo escribe directamente a ' . $e($name) . '.'
        . '</div></td></tr>'
        . '</table></td></tr></table></body></html>';

    return ['subject' => $asunto, 'html' => $html, 'text' => $text];
}
