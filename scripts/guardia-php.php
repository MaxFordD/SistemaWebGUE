<?php
/**
 * Guardia: se ejecuta ANTES de cualquier PHP de la web (auto_prepend_file en
 * public_html/.user.ini). El único script permitido es public_html/index.php;
 * cualquier otro (por ejemplo una webshell subida por un atacante) se corta aquí.
 *
 * Existe porque OpenLiteSpeed solo aplica las reglas del .htaccess al reiniciarse.
 * Si algo no se puede resolver, deja pasar (para no tumbar el sitio por error).
 */
$guardiaScript    = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
$guardiaPermitido = realpath(__DIR__ . '/../../public_html/index.php');

if ($guardiaScript !== false && $guardiaPermitido !== false && $guardiaScript !== $guardiaPermitido) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Acceso denegado.');
}
unset($guardiaScript, $guardiaPermitido);
