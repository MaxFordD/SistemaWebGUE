<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento de trámites en Mesa de Partes:
 *  - codigo: número de expediente que se le entrega al ciudadano (MP-2026-000123)
 *  - respuesta / fecha_respuesta / respondido_por: lo que el colegio le contesta
 *  - SP de consulta pública (código + DNI) y SP de cambio de estado con respuesta
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Mesa_Partes', function (Blueprint $table) {
            $table->string('codigo', 20)->nullable()->unique()->after('documento_id');
            $table->text('respuesta')->nullable()->after('estado');
            $table->dateTime('fecha_respuesta')->nullable()->after('respuesta');
            $table->integer('respondido_por')->nullable()->after('fecha_respuesta');
        });

        // Algunas bases traen un CHECK antiguo que solo permite Pendiente/Aceptado/Rechazado:
        // se reemplaza por uno con los estados nuevos (En revisión, Observado).
        // "Revisado" era un estado de versiones viejas del esquema: equivale a "En revisión".
        $this->reemplazarCheckEstado("'Pendiente','En revisión','Observado','Aceptado','Rechazado'", function () {
            DB::table('Mesa_Partes')->where('estado', 'Revisado')->update(['estado' => 'En revisión']);
        });

        // Código para los documentos que ya existían
        DB::statement("UPDATE Mesa_Partes
            SET codigo = CONCAT('MP-', YEAR(fecha_envio), '-', LPAD(documento_id, 6, '0'))
            WHERE codigo IS NULL");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_Listar');
        DB::unprepared("CREATE PROCEDURE sp_MesaPartes_Listar()
        BEGIN
            SELECT
                mp.documento_id,
                mp.codigo,
                mp.remitente,
                mp.dni,
                mp.correo,
                mp.asunto,
                td.nombre AS tipo_documento,
                mp.fecha_envio,
                mp.estado,
                mp.fecha_respuesta,
                mp.notificacion_estado,
                mp.notificacion_error
            FROM Mesa_Partes mp
            INNER JOIN Tipos_Documento td ON mp.tipo_documento_id = td.tipo_id
            ORDER BY mp.fecha_envio DESC;
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_ObtenerPorId');
        DB::unprepared("CREATE PROCEDURE sp_MesaPartes_ObtenerPorId(IN p_documento_id INT)
        BEGIN
            SELECT
                mp.documento_id,
                mp.codigo,
                mp.remitente,
                mp.dni,
                mp.correo,
                mp.asunto,
                mp.detalle,
                mp.archivo,
                mp.tipo_documento_id,
                td.nombre AS tipo_documento,
                mp.fecha_envio,
                mp.estado,
                mp.respuesta,
                mp.fecha_respuesta,
                mp.respondido_por,
                u.nombre_usuario AS respondido_por_usuario,
                mp.notificacion_estado,
                mp.notificacion_error
            FROM Mesa_Partes mp
            LEFT JOIN Tipos_Documento td ON mp.tipo_documento_id = td.tipo_id
            LEFT JOIN Usuario u ON u.usuario_id = mp.respondido_por
            WHERE mp.documento_id = p_documento_id;
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_CambiarEstado');
        DB::unprepared("CREATE PROCEDURE sp_MesaPartes_CambiarEstado(
            IN p_documento_id INT,
            IN p_estado VARCHAR(50),
            IN p_respuesta TEXT,
            IN p_usuario_id INT,
            OUT p_resultado TINYINT,
            OUT p_mensaje VARCHAR(200)
        )
        BEGIN
            IF NOT EXISTS (SELECT 1 FROM Mesa_Partes WHERE documento_id = p_documento_id) THEN
                SET p_resultado = 0;
                SET p_mensaje = 'Documento no encontrado';
            ELSE
                UPDATE Mesa_Partes
                SET estado          = p_estado,
                    respuesta       = NULLIF(TRIM(p_respuesta), ''),
                    fecha_respuesta = NOW(),
                    respondido_por  = p_usuario_id
                WHERE documento_id = p_documento_id;

                SET p_resultado = 1;
                SET p_mensaje = 'Estado actualizado correctamente';
            END IF;
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_ConsultarPublico');
        DB::unprepared("CREATE PROCEDURE sp_MesaPartes_ConsultarPublico(
            IN p_codigo VARCHAR(20),
            IN p_dni CHAR(8)
        )
        BEGIN
            SELECT
                mp.codigo,
                mp.remitente,
                mp.asunto,
                td.nombre AS tipo_documento,
                mp.fecha_envio,
                mp.estado,
                mp.respuesta,
                mp.fecha_respuesta
            FROM Mesa_Partes mp
            LEFT JOIN Tipos_Documento td ON mp.tipo_documento_id = td.tipo_id
            WHERE mp.codigo = p_codigo
              AND mp.dni = p_dni
            LIMIT 1;
        END");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_ConsultarPublico');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_CambiarEstado');
        DB::unprepared("CREATE PROCEDURE sp_MesaPartes_CambiarEstado(
            IN p_documento_id INT,
            IN p_estado VARCHAR(50),
            OUT p_resultado TINYINT,
            OUT p_mensaje VARCHAR(200)
        )
        BEGIN
            UPDATE Mesa_Partes SET estado = p_estado WHERE documento_id = p_documento_id;
            IF ROW_COUNT() = 0 THEN
                SET p_resultado = 0;
                SET p_mensaje = 'Documento no encontrado';
            ELSE
                SET p_resultado = 1;
                SET p_mensaje = 'Estado actualizado correctamente';
            END IF;
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_Listar');
        DB::unprepared("CREATE PROCEDURE sp_MesaPartes_Listar()
        BEGIN
            SELECT mp.documento_id, mp.remitente, mp.dni, mp.correo, mp.asunto,
                   td.nombre AS tipo_documento, mp.fecha_envio, mp.estado,
                   mp.notificacion_estado, mp.notificacion_error
            FROM Mesa_Partes mp
            INNER JOIN Tipos_Documento td ON mp.tipo_documento_id = td.tipo_id
            ORDER BY mp.fecha_envio DESC;
        END");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_MesaPartes_ObtenerPorId');
        DB::unprepared("CREATE PROCEDURE sp_MesaPartes_ObtenerPorId(IN p_documento_id INT)
        BEGIN
            SELECT mp.documento_id, mp.remitente, mp.dni, mp.correo, mp.asunto, mp.detalle,
                   mp.archivo, mp.tipo_documento_id, td.nombre AS tipo_documento,
                   mp.fecha_envio, mp.estado, mp.notificacion_estado, mp.notificacion_error
            FROM Mesa_Partes mp
            LEFT JOIN Tipos_Documento td ON mp.tipo_documento_id = td.tipo_id
            WHERE mp.documento_id = p_documento_id;
        END");

        // Los documentos en estados nuevos vuelven a Pendiente para poder restaurar el CHECK anterior
        DB::table('Mesa_Partes')->whereIn('estado', ['En revisión', 'Observado'])->update(['estado' => 'Pendiente']);
        $this->reemplazarCheckEstado("'Pendiente','Aceptado','Rechazado'");

        Schema::table('Mesa_Partes', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn(['codigo', 'respuesta', 'fecha_respuesta', 'respondido_por']);
        });
    }

    /**
     * Quita el CHECK CK_MP_Estado si existe y lo vuelve a crear con los estados dados.
     * Funciona en MariaDB y MySQL 8 (cada uno usa una sintaxis distinta para borrarlo);
     * en motores sin soporte de CHECK simplemente no hace nada.
     */
    private function reemplazarCheckEstado(string $estados, ?\Closure $antesDeCrear = null): void
    {
        try {
            $existe = DB::selectOne("SELECT COUNT(*) AS n FROM information_schema.CHECK_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'CK_MP_Estado'");
        } catch (\Throwable $e) {
            // MySQL < 8.0.16: no existen CHECK reales, solo se ajustan los datos
            if ($antesDeCrear) {
                $antesDeCrear();
            }
            return;
        }

        if ((int) ($existe->n ?? 0) > 0) {
            try {
                DB::statement('ALTER TABLE Mesa_Partes DROP CONSTRAINT CK_MP_Estado');
            } catch (\Throwable $e) {
                DB::statement('ALTER TABLE Mesa_Partes DROP CHECK CK_MP_Estado');
            }
        }

        if ($antesDeCrear) {
            $antesDeCrear();
        }

        // Si quedara algún estado fuera de la lista, no se crea el CHECK (fallaría la migración);
        // la aplicación igual valida los estados antes de guardarlos.
        $fueraDeLista = DB::selectOne("SELECT COUNT(*) AS n FROM Mesa_Partes WHERE estado NOT IN ({$estados})");
        if ((int) ($fueraDeLista->n ?? 0) > 0) {
            return;
        }

        DB::statement("ALTER TABLE Mesa_Partes ADD CONSTRAINT CK_MP_Estado CHECK (estado IN ({$estados}))");
    }
};
