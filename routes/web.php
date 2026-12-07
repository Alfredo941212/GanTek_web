
<?php

use App\Http\Controllers\Auth\SocialController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FincaController;
use App\Http\Controllers\GanadoController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\RegistroOrdenioController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\VacunacionController;
use App\Http\Controllers\VacunaController;
use App\Http\Controllers\VeterinarioController;
use App\Http\Controllers\TareaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\IaProduccionWebController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrdenioWebController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AnalisisProduccionWebController;
use App\Http\Controllers\ConfiguracionProduccionController;
use App\Http\Controllers\Api\ReporteProduccionPdfController;
use App\Http\Controllers\Api\ReporteProduccionExcelController;

Route::view('/', 'landing.index')->name('inicio');
Route::view('/aviso-privacidad', 'landing.aviso-privacidad')->name('privacidad');
Route::view('/terminos-condiciones', 'landing.terminos-condiciones')->name('terminos');
Route::view('/permisos', 'landing.permisos')->name('permisos');
Route::post('/contacto', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contacto.store');

Route::middleware('guest')->group(function (): void {

    Route::get('/registro', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/registro', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.process');

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.process');

    // Autenticación con Google
    Route::get('/auth/google', [SocialController::class, 'redirectToGoogle'])
        ->name('auth.google');

    Route::get('/auth/google/callback', [SocialController::class, 'handleGoogleCallback'])
        ->name('auth.google.callback');

    Route::get('/auth/google/confirmar', [SocialController::class, 'showGoogleConfirmation'])->name('auth.google.confirm');
    Route::post('/auth/google/confirmar', [SocialController::class, 'confirmGoogleRegistration'])->middleware('throttle:5,1')->name('auth.google.confirm.process');

    // Páginas legales públicas de GanTek
    Route::view('/privacidad', 'legal.privacidad')
        ->name('legal.privacidad');

    Route::view('/terminos', 'legal.terminos')
        ->name('legal.terminos');

    Route::view('/eliminacion-datos', 'legal.eliminacion-datos')
        ->name('legal.eliminacion-datos');

    // Ruta alternativa para el retorno de Google en HostGator.
    Route::get('/google/retorno', [SocialController::class, 'handleGoogleCallback'])
        ->name('auth.google.retorno');

    // Recuperación de contraseña
    Route::get('/olvide-contrasena', [AuthController::class, 'showForgotPassword'])
        ->name('password.request');

    Route::post('/olvide-contrasena', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/restablecer-contrasena/{token}', [AuthController::class, 'showResetPassword'])
        ->name('password.reset');

    Route::post('/restablecer-contrasena', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::get('/ordenios', [OrdenioWebController::class, 'index'])
        ->name('ordenios.index');

    Route::get('/jornadas-ordenio', [OrdenioWebController::class, 'index'])
        ->name('jornadas-ordenio.index');
});

// Rutas para usuarios autenticados
Route::middleware('auth')->group(function (): void {
    Route::post('/plan-y-pagos/vincular', [SubscriptionController::class, 'sendPublicPlanLink'])
        ->middleware('throttle:3,1')->name('subscription.send-public-link');
    Route::get('/plan-y-pagos/vincular', [SubscriptionController::class, 'linkPublicPlan'])
        ->middleware(['signed', 'throttle:6,1'])->name('subscription.link-public');
    Route::get('/plan-y-pagos', [SubscriptionController::class, 'show'])->name('subscription.show');
    Route::post('/plan-y-pagos', [SubscriptionController::class, 'start'])->middleware('throttle:6,1')->name('subscription.start');
    Route::post('/plan-y-pagos/cancelar', [SubscriptionController::class, 'cancel'])->middleware('throttle:6,1')->name('subscription.cancel');

    // Cerrar sesión
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Perfil del usuario
    Route::get('/perfil', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/perfil', [ProfileController::class, 'update'])
        ->name('profile.update');

    // Agenda
    Route::get('/agenda', [TareaController::class, 'index'])
        ->name('agenda.index');

    Route::post('/agenda', [TareaController::class, 'store'])
        ->name('agenda.store');

    Route::patch('/agenda/{tarea}/completar', [TareaController::class, 'completar'])
        ->name('agenda.completar');

    Route::patch('/agenda/{tarea}/cancelar', [TareaController::class, 'cancelar'])
        ->name('agenda.cancelar');

    Route::delete('/agenda/{tarea}', [TareaController::class, 'destroy'])
        ->name('agenda.destroy');

    // Fincas
    Route::resource('fincas', FincaController::class)
        ->parameters(['fincas' => 'finca'])
        ->except('show');

    // Lotes
    Route::resource('lotes', LoteController::class)
        ->parameters(['lotes' => 'lote'])
        ->except('show');

    // Ganado
    Route::resource('ganado', GanadoController::class)
        ->parameters(['ganado' => 'ganado']);

    // Veterinarios
    Route::resource('veterinarios', VeterinarioController::class)
        ->parameters(['veterinarios' => 'veterinario'])
        ->except('show');

    // Vacunas
    Route::resource('vacunas', VacunaController::class)
        ->parameters(['vacunas' => 'vacuna'])
        ->except('show');

    // Vacunaciones
    Route::resource('vacunaciones', VacunacionController::class)
        ->parameters(['vacunaciones' => 'vacunacion'])
        ->except('show');

    // Ordeños
    Route::resource('ordenios', RegistroOrdenioController::class)
        ->parameters(['ordenios' => 'ordenio'])
        ->except('show');

    Route::get(
        '/analisis-produccion',
        [AnalisisProduccionWebController::class, 'index']
    )->name('produccion.analisis');
    // Producción y reportes
    Route::get('/produccion', [ReportController::class, 'index'])
        ->name('produccion.index');

    Route::get('/reportes', [ReportController::class, 'index'])
        ->name('reportes.index');

    Route::get(
        '/analisis-ia',
        [IaProduccionWebController::class, 'index']
    )->name('ia.index');

    Route::get(
        '/produccion/configuracion',
        [ConfiguracionProduccionController::class, 'edit']
    )->name('produccion.configuracion.edit');

    Route::put(
        '/produccion/configuracion',
        [ConfiguracionProduccionController::class, 'update']
    )->name('produccion.configuracion.update');

    Route::get(
        '/reportes/produccion/pdf',
        ReporteProduccionPdfController::class
    )->name('reportes.produccion.pdf');

    Route::get(
        '/reportes/produccion/excel',
        ReporteProduccionExcelController::class
    )->name('reportes.produccion.excel');

    Route::get('/descargar-app', function () {
        return view('descargar-app', [
            'apkDisponible' => is_file(
                public_path('descargas/GanTek.apk')
            ),
        ]);
    })->name('descargar.app');
});
