<?php
/**
 * APPE — Email via Brevo API (gratis, 300 emails/día)
 *
 * SETUP (2 minutos):
 * 1. Crea cuenta gratis en: brevo.com
 * 2. Ve a: Settings → SMTP & API → API Keys → Create a new API key
 * 3. Copia la API key y pégala en BREVO_API_KEY abajo
 * 4. En "Sender email" usa el correo con que te registraste en Brevo
 */

// Carga las credenciales desde secrets.php (no subido a GitHub)
require_once __DIR__ . '/secrets.php';

define('BREVO_SENDER', 'ednajuan96@gmail.com');
define('NOTIFY_TO',    'ednajuan96@gmail.com');

function appe_send_email(string $to, string $subject, string $html): bool {
    if (!function_exists('curl_init')) return false;

    $payload = json_encode([
        'sender'      => ['name' => 'APPE Platform', 'email' => BREVO_SENDER],
        'to'          => [['email' => $to]],
        'subject'     => $subject,
        'htmlContent' => $html,
    ]);

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . BREVO_API_KEY,
        ],
    ]);

    $response = curl_exec($ch);
    $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status !== 201) {
        error_log("APPE Mailer error [$status]: $response");
        return false;
    }

    return true;
}
