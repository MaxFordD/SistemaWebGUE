<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RecuperarContrasenaController;
use App\Http\Controllers\ComiteDirectivoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NoticiaController;
use App\Http\Controllers\MesaPartesController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\UsuarioRolController;
use App\Http\Controllers\Admin\GradoController;
use App\Http\Controllers\Admin\SeccionController;
use App\Http\Controllers\Admin\AlumnoController;
use App\Http\Controllers\Admin\AsistenciaController;
use App\Http\Controllers\Admin\ImagenInicioController;
use App\Http\Controllers\HistoriaLegadoController;
use App\Http\Controllers\NosotrosController;
use App\Http\Controllers\Admin\HistoriaLegadoController as AdminHistoriaLegadoController;
use App\Http\Controllers\Admin\NosotrosController as AdminNosotrosController;
use App\Http\Controllers\Admin\RolPermisoController;
use App\Http\Controllers\Admin\AsistenciaConfiguracionController;
use App\Http\Controllers\Admin\DiaNoHabilController;

// === Autenticación ===
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store')->middleware('throttle:5,1');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

// === Recuperar contraseña (enlace por correo, de un solo uso) ===
Route::get('/olvide-contrasena', [RecuperarContrasenaController::class, 'solicitar'])->name('password.solicitar');
Route::post('/olvide-contrasena', [RecuperarContrasenaController::class, 'enviarEnlace'])->name('password.enviar')->middleware('throttle:3,1');
Route::get('/restablecer-contrasena/{token}', [RecuperarContrasenaController::class, 'formulario'])->name('password.restablecer');
Route::post('/restablecer-contrasena/{token}', [RecuperarContrasenaController::class, 'restablecer'])->name('password.actualizar')->middleware('throttle:5,1');

// === Rutas Públicas ===
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/nosotros', [NosotrosController::class, 'index'])->name('nosotros');
Route::get('/comite-directivo', [ComiteDirectivoController::class, 'index'])->name('comite-directivo');
Route::get('/historia-legado', [HistoriaLegadoController::class, 'index'])->name('historia-legado');

// === Mesa de Partes (Público) ===
Route::get('/mesa-partes/create', [MesaPartesController::class, 'create'])->name('mesa.create');
Route::post('/mesa-partes', [MesaPartesController::class, 'store'])->name('mesa.store')->middleware('throttle:3,1');
// Consulta del estado de un trámite (código + DNI). Throttle para que no se puedan probar códigos en masa.
Route::get('/mesa-partes/consulta', [MesaPartesController::class, 'consulta'])->name('mesa.consulta');
Route::post('/mesa-partes/consulta', [MesaPartesController::class, 'consultar'])->name('mesa.consultar')->middleware('throttle:10,1');

// === Noticias (Público) ===
Route::get('/noticias', [NoticiaController::class, 'index'])->name('noticias.index');
Route::get('/noticias/{id}', [NoticiaController::class, 'show'])
	->whereNumber('id')
	->name('noticias.show');

// === Perfil propio ===
Route::middleware(['auth'])->group(function () {
    Route::get('/perfil/contrasena', [UsuarioController::class, 'perfilContrasena'])->name('perfil.contrasena');
    Route::post('/perfil/contrasena', [UsuarioController::class, 'perfilUpdateContrasena'])->name('perfil.contrasena.update');
});

// === Administración - Dashboard ===
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
});

// === Administración - por permiso (Director/Administrador siempre tienen acceso total) ===

// Permisos por Rol y Roles: acciones sensibles de todo el sistema
Route::middleware(['auth', 'permission:permisos.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/roles-permisos', [RolPermisoController::class, 'index'])->name('roles-permisos.index');
	Route::put('/roles-permisos/{rol}', [RolPermisoController::class, 'update'])->name('roles-permisos.update');
});

Route::middleware(['auth', 'permission:roles.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
	Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
	Route::post('/roles/{id}', [RoleController::class, 'update'])->name('roles.update');
	Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');
	Route::delete('/roles/{id}/force', [RoleController::class, 'forceDestroy'])->name('roles.force-destroy');
});

Route::middleware(['auth', 'permission:roles.asignar'])->prefix('admin')->name('admin.')->group(function () {
	// Asignación Usuario-Rol
	Route::get('/usuario-rol', [UsuarioRolController::class, 'index'])->name('usuario-rol.index');
	Route::get('/usuario-rol/{usuarioId}', [UsuarioRolController::class, 'show'])->name('usuario-rol.show');
	Route::post('/usuario-rol/asignar', [UsuarioRolController::class, 'asignar'])->name('usuario-rol.asignar');
	Route::post('/usuario-rol/remover', [UsuarioRolController::class, 'remover'])->name('usuario-rol.remover');
});

// Personas
Route::middleware(['auth', 'permission:personas.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/personas', [PersonaController::class, 'index'])->name('personas.index');
	Route::post('/personas', [PersonaController::class, 'store'])->name('personas.store');
	Route::post('/personas/{id}', [PersonaController::class, 'update'])->name('personas.update');
	Route::delete('/personas/{id}', [PersonaController::class, 'destroy'])->name('personas.destroy');
});

// Usuarios
Route::middleware(['auth', 'permission:usuarios.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
	Route::get('/usuarios/create', [UsuarioController::class, 'create'])->name('usuarios.create');
	Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
	Route::get('/usuarios/{id}/edit', [UsuarioController::class, 'edit'])->name('usuarios.edit');
	Route::post('/usuarios/{id}', [UsuarioController::class, 'update'])->name('usuarios.update');
	Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
	Route::get('/usuarios/{id}/change-password', [UsuarioController::class, 'changePassword'])->name('usuarios.change-password');
	Route::post('/usuarios/{id}/change-password', [UsuarioController::class, 'updatePassword'])->name('usuarios.update-password');
});

// Bitácora
Route::middleware(['auth', 'permission:bitacora.ver,bitacora.ver_mesa_partes'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/bitacora', [\App\Http\Controllers\Admin\BitacoraController::class, 'index'])->name('bitacora.index');
});

// Imágenes del inicio
Route::middleware(['auth', 'permission:imagenes.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/imagenes-inicio', [ImagenInicioController::class, 'index'])->name('imagenes-inicio.index');
	Route::post('/imagenes-inicio', [ImagenInicioController::class, 'store'])->name('imagenes-inicio.store');
	Route::put('/imagenes-inicio/{id}', [ImagenInicioController::class, 'update'])->name('imagenes-inicio.update');
	Route::delete('/imagenes-inicio/{id}', [ImagenInicioController::class, 'destroy'])->name('imagenes-inicio.destroy');
});

// Comité Directivo
Route::middleware(['auth', 'permission:comite.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/comite-directivo', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'index'])->name('comite-directivo.index');
	Route::get('/comite-directivo/inactivos', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'inactivos'])->name('comite-directivo.inactivos');
	Route::get('/comite-directivo/create', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'create'])->name('comite-directivo.create');
	Route::post('/comite-directivo', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'store'])->name('comite-directivo.store');
	Route::get('/comite-directivo/{id}/edit', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'edit'])->name('comite-directivo.edit');
	Route::put('/comite-directivo/{id}', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'update'])->name('comite-directivo.update');
	Route::delete('/comite-directivo/{id}', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'destroy'])->name('comite-directivo.destroy');
	Route::post('/comite-directivo/{id}/restore', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'restore'])->name('comite-directivo.restore');
	Route::delete('/comite-directivo/{id}/force', [\App\Http\Controllers\Admin\ComiteDirectivoController::class, 'forceDelete'])->name('comite-directivo.force-delete');
});

// Historia y Legado
Route::middleware(['auth', 'permission:historia.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/historia-legado',              [AdminHistoriaLegadoController::class, 'index'])->name('historia-legado.index');
	Route::post('/historia-legado',             [AdminHistoriaLegadoController::class, 'store'])->name('historia-legado.store');
	Route::put('/historia-legado/{id}',         [AdminHistoriaLegadoController::class, 'update'])->name('historia-legado.update');
	Route::delete('/historia-legado/{id}',      [AdminHistoriaLegadoController::class, 'destroy'])->name('historia-legado.destroy');
});

// Nosotros
Route::middleware(['auth', 'permission:nosotros.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/nosotros/edit',  [AdminNosotrosController::class, 'edit'])->name('nosotros.edit');
	Route::put('/nosotros',       [AdminNosotrosController::class, 'update'])->name('nosotros.update');
});

// === Módulo Asistencia - Grados y Secciones ===
Route::middleware(['auth', 'permission:grados.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/grados', [GradoController::class, 'index'])->name('grados.index');
    Route::post('/grados', [GradoController::class, 'store'])->name('grados.store');
    Route::put('/grados/{id}', [GradoController::class, 'update'])->name('grados.update');
    Route::delete('/grados/{id}', [GradoController::class, 'destroy'])->name('grados.destroy');
});

Route::middleware(['auth', 'permission:secciones.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/secciones', [SeccionController::class, 'index'])->name('secciones.index');
    Route::post('/secciones', [SeccionController::class, 'store'])->name('secciones.store');
    Route::put('/secciones/{id}', [SeccionController::class, 'update'])->name('secciones.update');
    Route::delete('/secciones/{id}', [SeccionController::class, 'destroy'])->name('secciones.destroy');
});

// Configuración de Asistencia (horarios, umbral de alertas, límite de días de edición, días no hábiles)
Route::middleware(['auth', 'permission:asistencia.configurar'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/asistencia/configuracion', [AsistenciaConfiguracionController::class, 'index'])->name('asistencia.configuracion.index');
    Route::put('/asistencia/configuracion', [AsistenciaConfiguracionController::class, 'update'])->name('asistencia.configuracion.update');

    Route::get('/asistencia/dias-no-habiles', [DiaNoHabilController::class, 'index'])->name('asistencia.dias-no-habiles.index');
    Route::post('/asistencia/dias-no-habiles', [DiaNoHabilController::class, 'store'])->name('asistencia.dias-no-habiles.store');
    Route::delete('/asistencia/dias-no-habiles/{id}', [DiaNoHabilController::class, 'destroy'])->name('asistencia.dias-no-habiles.destroy');
});

// === Módulo Asistencia - Registro (registrar día a día, incluye escaneo QR) ===
Route::middleware(['auth', 'permission:asistencia.registrar'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/asistencia', [AsistenciaController::class, 'index'])->name('asistencia.index');
    Route::post('/asistencia/guardar', [AsistenciaController::class, 'guardar'])->name('asistencia.guardar');
    Route::post('/asistencia/escanear', [AsistenciaController::class, 'escanear'])->name('asistencia.escanear');
});

// === Módulo Asistencia - Historial y Reportes ===
Route::middleware(['auth', 'permission:asistencia.reportes'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/asistencia/historial', [AsistenciaController::class, 'historialSeccion'])->name('asistencia.historial-seccion');
    Route::get('/asistencia/alumno/{alumnoId}', [AsistenciaController::class, 'historialAlumno'])->name('asistencia.historial-alumno');
    Route::get('/asistencia/reporte/pdf', [AsistenciaController::class, 'reportePdf'])->name('asistencia.reporte-pdf');
    Route::get('/asistencia/reporte/excel', [AsistenciaController::class, 'reporteExcel'])->name('asistencia.reporte-excel');
    Route::get('/asistencia/alumno/{alumnoId}/pdf', [AsistenciaController::class, 'reporteAlumnoPdf'])->name('asistencia.reporte-alumno-pdf');
    Route::get('/asistencia/alumno/{alumnoId}/excel', [AsistenciaController::class, 'reporteAlumnoExcel'])->name('asistencia.reporte-alumno-excel');
});

// === Módulo Asistencia - Alumnos ===
Route::middleware(['auth', 'permission:alumnos.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/alumnos', [AlumnoController::class, 'index'])->name('alumnos.index');
    Route::get('/alumnos/exportar', [AlumnoController::class, 'exportar'])->name('alumnos.exportar');
    Route::get('/alumnos/plantilla', [AlumnoController::class, 'plantilla'])->name('alumnos.plantilla');
    Route::get('/alumnos/qr-todos', [AlumnoController::class, 'qrTodos'])->name('alumnos.qrTodos');
    Route::get('/alumnos/{id}/qr', [AlumnoController::class, 'qr'])->name('alumnos.qr');
    Route::post('/alumnos', [AlumnoController::class, 'store'])->name('alumnos.store');
    Route::put('/alumnos/{id}', [AlumnoController::class, 'update'])->name('alumnos.update');
    Route::delete('/alumnos/{id}', [AlumnoController::class, 'destroy'])->name('alumnos.destroy');
    Route::post('/alumnos/importar/preview', [AlumnoController::class, 'importarPreview'])->name('alumnos.importar.preview');
    Route::post('/alumnos/importar/confirmar', [AlumnoController::class, 'importarConfirmar'])->name('alumnos.importar.confirmar');
});

// Alumnos - eliminación permanente (irreversible): permiso aparte, no lo tiene Auxiliar por defecto
Route::middleware(['auth', 'permission:alumnos.eliminar'])->prefix('admin')->name('admin.')->group(function () {
    Route::delete('/alumnos/{id}/borrar', [AlumnoController::class, 'borrar'])->name('alumnos.borrar');
    Route::post('/alumnos/borrar-masivo', [AlumnoController::class, 'borrarMasivo'])->name('alumnos.borrarMasivo');
});

// === Mesa de Partes - Gestión ===
Route::middleware(['auth', 'permission:mesa.admin'])->prefix('admin')->name('admin.')->group(function () {
	Route::get('/mesa-partes', [MesaPartesController::class, 'index'])->name('mesa.index');
	Route::get('/mesa-partes/{id}', [MesaPartesController::class, 'show'])->name('mesa.show');
	Route::post('/mesa-partes/{id}/estado', [MesaPartesController::class, 'updateEstado'])->name('mesa.estado');
	Route::post('/mesa-partes/{id}/reabrir', [MesaPartesController::class, 'reabrir'])->name('mesa.reabrir'); // solo Director/Admin (se valida en el controlador)
	Route::delete('/mesa-partes/{id}', [MesaPartesController::class, 'destroy'])->name('mesa.destroy');
});

// === Noticias - Gestión ===
Route::middleware(['auth', 'permission:noticias.admin'])->group(function () {
	Route::get('/noticias/create', [NoticiaController::class, 'create'])->name('noticias.create');
	Route::post('/noticias', [NoticiaController::class, 'store'])->name('noticias.store');
	Route::get('/noticias/{id}/edit', [NoticiaController::class, 'edit'])->whereNumber('id')->name('noticias.edit');
	Route::put('/noticias/{id}', [NoticiaController::class, 'update'])->whereNumber('id')->name('noticias.update');
	Route::delete('/noticias/{id}', [NoticiaController::class, 'destroy'])->whereNumber('id')->name('noticias.destroy');
});
