<?php

function recaptcha_secret(string $variable = 'RECAPTCHA_SECRET'): string
{
    $secret = getenv($variable);
    if (!is_string($secret) || trim($secret) === '') {
        error_log('Falta configurar la variable de reCAPTCHA: ' . $variable);
        http_response_code(500);
        exit('No se pudo verificar reCAPTCHA. Contactá al administrador.');
    }

    return trim($secret);
}
