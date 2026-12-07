<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * "¿Olvidaste tu contraseña?": envía un enlace de un solo uso (60 min) al correo
 * registrado en la Persona del usuario.
 */
class RecuperarContrasenaController extends Controller
{
    private const MINUTOS_VIGENCIA = 60;

    /** Mensaje único, exista o no la cuenta: así no se puede averiguar qué usuarios existen. */
    private const MENSAJE_ENVIADO = 'Si los datos corresponden a una cuenta activa con correo registrado, '
        . 'te enviamos un enlace para crear una nueva contraseña. Revisa tu bandeja de entrada (y la carpeta de spam). '
        . 'El enlace vence en 60 minutos.';

    public function solicitar()
    {
        return view('auth.olvide-contrasena');
    }

    public function enviarEnlace(Request $request)
    {
        $request->validate(
            ['identificador' => ['required', 'string', 'max:100']],
            ['identificador.required' => 'Ingresa tu nombre de usuario o tu correo.']
        );

        $dato = trim($request->identificador);

        $usuario = DB::table('Usuario as u')
            ->join('Persona as p', 'p.persona_id', '=', 'u.persona_id')
            ->where('u.estado', 'A')
            ->where(fn($q) => $q->where('u.nombre_usuario', $dato)->orWhere('p.correo', $dato))
            ->first(['u.usuario_id', 'u.nombre_usuario', 'p.nombres', 'p.correo']);

        if ($usuario && filled($usuario->correo)) {
            $token = Str::random(64);

            DB::table('RecuperacionContrasena')->updateOrInsert(
                ['usuario_id' => $usuario->usuario_id],
                [
                    'token_hash' => hash('sha256', $token),
                    'expira_en'  => now()->addMinutes(self::MINUTOS_VIGENCIA),
                    'creado_en'  => now(),
                ]
            );

            try {
                $this->enviarCorreo($usuario, route('password.restablecer', $token));
            } catch (\Throwable $e) {
                Log::error("Recuperar contraseña: no se pudo enviar el correo a usuario {$usuario->usuario_id}: " . $e->getMessage());
                return back()->withInput()->with('error',
                    'No pudimos enviar el correo en este momento. Intenta más tarde o pide al Administrador que restablezca tu contraseña.');
            }
        }

        return back()->with('success', self::MENSAJE_ENVIADO);
    }

    public function formulario(string $token)
    {
        if (!$this->buscarPorToken($token)) {
            return redirect()->route('password.solicitar')
                ->with('error', 'El enlace no es válido o ya venció. Solicita uno nuevo.');
        }

        return view('auth.restablecer-contrasena', compact('token'));
    }

    public function restablecer(Request $request, string $token)
    {
        $registro = $this->buscarPorToken($token);
        if (!$registro) {
            return redirect()->route('password.solicitar')
                ->with('error', 'El enlace no es válido o ya venció. Solicita uno nuevo.');
        }

        $data = $request->validate([
            'contrasena_nueva' => 'required|string|min:6|confirmed',
        ], [
            'contrasena_nueva.required'  => 'La contraseña nueva es obligatoria',
            'contrasena_nueva.min'       => 'La contraseña debe tener al menos 6 caracteres',
            'contrasena_nueva.confirmed' => 'Las contraseñas no coinciden',
        ]);

        DB::transaction(function () use ($registro, $data) {
            DB::table('Usuario')
                ->where('usuario_id', $registro->usuario_id)
                ->update(['contrasena' => Hash::make($data['contrasena_nueva'])]);

            // Un solo uso
            DB::table('RecuperacionContrasena')->where('usuario_id', $registro->usuario_id)->delete();
        });

        try {
            DB::statement('SET @res = 0, @msg = ""');
            DB::statement('CALL sp_Bitacora_Insertar(?, ?, ?, @res, @msg)', [
                $registro->usuario_id, 'usuarios', 'Restableció su contraseña con el enlace enviado a su correo',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Bitácora (restablecer contraseña): ' . $e->getMessage());
        }

        return redirect()->route('login')
            ->with('success', 'Tu contraseña se cambió correctamente. Ya puedes ingresar con la nueva.');
    }

    private function buscarPorToken(string $token): ?object
    {
        return DB::table('RecuperacionContrasena as r')
            ->join('Usuario as u', 'u.usuario_id', '=', 'r.usuario_id')
            ->where('r.token_hash', hash('sha256', $token))
            ->where('r.expira_en', '>', now())
            ->where('u.estado', 'A')
            ->first(['r.usuario_id']);
    }

    private function enviarCorreo(object $usuario, string $url): void
    {
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        Mail::html("
            <p>Hola <b>{$e($usuario->nombres)}</b>,</p>
            <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta
               <b>{$e($usuario->nombre_usuario)}</b> en el sistema web de la I.E. José Faustino Sánchez Carrión.</p>
            <p><a href=\"{$url}\" style=\"display:inline-block;padding:10px 18px;background:#7a1a0c;color:#fff;border-radius:8px;text-decoration:none;font-weight:bold\">Crear nueva contraseña</a></p>
            <p>O copia este enlace en tu navegador:<br><small>{$url}</small></p>
            <p>El enlace vence en " . self::MINUTOS_VIGENCIA . " minutos y solo se puede usar una vez.
               Si tú no lo pediste, ignora este correo: tu contraseña no cambiará.</p>
            <p>I.E. José Faustino Sánchez Carrión</p>
        ", function ($msg) use ($usuario) {
            $msg->to($usuario->correo)->subject('Restablecer contraseña - Sistema Web IE JFSC');
        });
    }
}
