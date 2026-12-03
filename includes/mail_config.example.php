<?php
// Copia de ejemplo. Copiar como mail_config.php y completar con las credenciales reales.
// mail_config.php NO se versiona: esta en .gitignore y se sube aparte al servidor.
declare(strict_types=1);

/**
 * Configuracion del envio de correo.
 * Este archivo NO se sirve por HTTP: includes/.htaccess lo bloquea.
 */
return [
    'host'      => 'mail.tudominio.com',
    'port'      => 587,
    'secure'    => 'tls',

    'user'      => 'no-reply@tudominio.com',
    'pass'      => '',

    'from'      => 'no-reply@ownconsultoria.com',
    'from_name' => 'OWN Consultoría',

    'to'        => [
        'gonzalo.morales@openwork-nature.com',
        'gerencia@openwork-nature.com',
    ],
];
