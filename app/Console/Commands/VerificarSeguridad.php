<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Vigilante de integridad. Se ejecuta por cron cada pocas horas en el servidor y
 * avisa por correo si detecta lo que dejó el ataque de sep-2026:
 *  - archivos del código modificados respecto a git (ej. bootstrap/app.php inyectado)
 *  - archivos .php desconocidos en la raíz web (ej. private.php = webshell)
 *  - archivos ejecutables dentro de las subidas (storage/app/public)
 *
 * Uso:  php artisan seguridad:verificar [--webroot=/ruta/public_html] [--sin-correo]
 */
class VerificarSeguridad extends Command
{
    protected $signature = 'seguridad:verificar
                            {--webroot= : Raíz web pública (por defecto ../public_html si existe, si no public/)}
                            {--sin-correo : Solo mostrar el resultado, sin enviar correo}';

    protected $description = 'Revisa que el código no haya sido modificado y que no haya archivos PHP extraños';

    /** Carpetas del código que nunca deberían cambiar fuera de un despliegue (git pull). */
    private const RUTAS_VIGILADAS = ['app', 'bootstrap/app.php', 'config', 'routes', 'resources', 'database', 'public', 'artisan', 'composer.json', 'composer.lock'];

    /** Lo único que puede haber como archivo real (no enlace) en la raíz web. */
    private const PERMITIDOS_WEBROOT = ['index.php', '.htaccess', '.user.ini'];

    public function handle(): int
    {
        $base     = base_path();
        $webroot  = $this->option('webroot') ?: (is_dir(dirname($base) . '/public_html') ? dirname($base) . '/public_html' : public_path());
        $hallazgos = [];

        // 1) Código modificado respecto a git (ignora fin de línea y cambios de permisos)
        $rutas = implode(' ', array_map('escapeshellarg', self::RUTAS_VIGILADAS));
        $git   = 'git -C ' . escapeshellarg($base) . ' -c core.safecrlf=false -c core.fileMode=false';
        $null  = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $salida = [];
        exec("{$git} diff --ignore-cr-at-eol --name-only HEAD -- {$rutas} 2>{$null}", $salida, $codigo);
        if ($codigo !== 0) {
            $hallazgos[] = 'No se pudo ejecutar git para comprobar el código (¿git instalado? ¿carpeta .git intacta?).';
        }
        foreach (array_filter($salida) as $archivo) {
            $hallazgos[] = "Archivo del código MODIFICADO fuera de un despliegue: {$archivo}";
        }

        // Archivos nuevos no versionados dentro del código vigilado (ej. un .php "plantado" en app/)
        $nuevos = [];
        exec("{$git} ls-files --others --exclude-standard -- {$rutas} 2>{$null}", $nuevos);
        foreach (array_filter($nuevos) as $archivo) {
            $hallazgos[] = "Archivo NUEVO no versionado en el código: {$archivo}";
        }

        // 2) Raíz web: solo index.php y .htaccess como archivos reales; el resto deben ser enlaces al proyecto
        if (is_dir($webroot)) {
            foreach (scandir($webroot) ?: [] as $nombre) {
                if ($nombre === '.' || $nombre === '..') {
                    continue;
                }
                $ruta = $webroot . '/' . $nombre;
                if (is_link($ruta) || in_array($nombre, self::PERMITIDOS_WEBROOT, true)) {
                    continue;
                }
                if (realpath($webroot) === realpath(public_path())) {
                    continue; // en local la raíz web es public/: ya la cubre git
                }
                $hallazgos[] = "Archivo desconocido en la raíz web: {$nombre} (dueño: " . $this->duenio($ruta) . ')';
            }
        } else {
            $hallazgos[] = "No existe la raíz web indicada: {$webroot}";
        }

        // 3) Subidas: nunca deberían contener scripts
        $subidas = storage_path('app/public');
        if (is_dir($subidas)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($subidas, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (preg_match('/\.(php\d?|phtml|phar|pl|py|sh|cgi)$/i', $f->getFilename())) {
                    $hallazgos[] = 'Script dentro de las subidas: ' . str_replace(base_path() . '/', '', $f->getPathname());
                }
            }
        }

        if (empty($hallazgos)) {
            $this->info('Sin hallazgos: el código coincide con git y no hay archivos extraños.');
            return self::SUCCESS;
        }

        $this->error(count($hallazgos) . ' hallazgo(s):');
        foreach ($hallazgos as $h) {
            $this->line(" - {$h}");
        }
        Log::warning('seguridad:verificar encontró ' . count($hallazgos) . ' hallazgo(s)', $hallazgos);

        if (!$this->option('sin-correo')) {
            $this->avisar($hallazgos);
        }

        return self::FAILURE;
    }

    private function duenio(string $ruta): string
    {
        $uid = @fileowner($ruta);
        if ($uid === false) {
            return '?';
        }
        return function_exists('posix_getpwuid') ? (posix_getpwuid($uid)['name'] ?? (string) $uid) : (string) $uid;
    }

    private function avisar(array $hallazgos): void
    {
        $destino = config('app.seguridad_email');
        if (!$destino) {
            $this->warn('No hay SEGURIDAD_EMAIL ni ADMIN_EMAIL configurado: no se envió correo.');
            return;
        }

        $lista = implode('', array_map(fn($h) => '<li>' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</li>', $hallazgos));
        try {
            Mail::html("
                <p><b>⚠ Alerta de seguridad en " . htmlspecialchars(config('app.url'), ENT_QUOTES, 'UTF-8') . "</b></p>
                <p>El vigilante automático encontró cambios que no vienen de un despliegue normal:</p>
                <ul>{$lista}</ul>
                <p>Si nadie del equipo hizo estos cambios, el servidor podría estar comprometido otra vez.
                   Revisa los archivos indicados y compáralos con el repositorio (git diff).</p>
            ", fn($m) => $m->to($destino)->subject('⚠ Alerta de seguridad - Sistema Web IE JFSC'));
            $this->info("Aviso enviado a {$destino}.");
        } catch (\Throwable $e) {
            Log::error('seguridad:verificar no pudo enviar el correo: ' . $e->getMessage());
            $this->error('No se pudo enviar el correo: ' . $e->getMessage());
        }
    }
}
