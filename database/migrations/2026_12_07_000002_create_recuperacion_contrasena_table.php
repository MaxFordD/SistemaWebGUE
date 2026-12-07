<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enlaces de "¿Olvidaste tu contraseña?". El correo del usuario vive en Persona,
 * por eso no se usa el password_resets estándar de Laravel (que espera un email en el usuario).
 * Se guarda solo el hash del token: quien lea la tabla no puede usar los enlaces.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('RecuperacionContrasena')) {
            return;
        }

        Schema::create('RecuperacionContrasena', function (Blueprint $table) {
            $table->increments('recuperacion_id');
            $table->integer('usuario_id')->unique(); // un enlace vigente por usuario
            $table->string('token_hash', 64);
            $table->dateTime('expira_en');
            $table->timestamp('creado_en')->useCurrent();
            $table->foreign('usuario_id')->references('usuario_id')->on('Usuario')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('RecuperacionContrasena');
    }
};
