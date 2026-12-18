<?php

namespace App\Providers;

use App\Http\Middleware\VerificarCuentaActiva;
use App\Models\Usuario;
use App\Modules\BusquedaConsulta\CU32_AsistenteVirtual\Plantillas;
use App\Services\BitacoraService;
use App\Modules\ReportesAdministracion\CU20_GenerarReportes\ServicioDeIa;
use App\Modules\ReportesAdministracion\CU20_GenerarReportes\ServicioGemini;
use App\Support\BrevoTransport;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // CU20: el proveedor de IA se puede cambiar aquí sin tocar el resto.
        $this->app->bind(ServicioDeIa::class, ServicioGemini::class);
    }

    public function boot(): void
    {
        // Mensajes del sistema (validaciones, etc.) en español.
        $this->app->setLocale('es');

        // Hora de Bolivia (las fechas de la bitácora y del historial salen en hora local).
        config(['app.timezone' => 'America/La_Paz']);
        date_default_timezone_set('America/La_Paz');

        // El login (CU1) usa nuestra tabla USUARIO en lugar de la tabla "users" de Laravel.
        config(['auth.providers.users.model' => Usuario::class]);

        // La bitácora escucha inicios/cierres de sesión y cambios de contraseña.
        BitacoraService::escuchar();

        // CU33: cualquier cambio que alimente el panel de indicadores avisa en tiempo real (y limpia su caché).
        foreach ([\App\Models\Pago::class, \App\Models\Contrato::class, \App\Models\Propiedad::class, \App\Models\Visita::class, \App\Models\Cliente::class,
            \App\Models\Interes::class, \App\Models\Resena::class, \App\Models\Conversacion::class, \App\Models\MensajeAsistente::class] as $modelo) {
            $modelo::observe(\App\Observers\IndicadoresObserver::class);
        }

        // Correo real en producción (MAIL_MAILER=brevo): envío por la API web de Brevo.
        Mail::extend('brevo', fn (array $config) => new BrevoTransport(config('services.brevo.key')));

        // Límites por usuario (o por IP) de los reportes: generar y exportar consumen CPU, memoria y, con IA, cuota del proveedor.
        RateLimiter::for('reportes-generar', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->idusuario ?: $request->ip()));
        foreach (['pagos-registrar', 'reservas-registrar', 'contratos-registrar'] as $nombre) {
            RateLimiter::for($nombre, fn (Request $request) => Limit::perMinute(30)->by($request->user()?->idusuario ?: $request->ip()));
        }
        RateLimiter::for('reportes-exportar', fn (Request $request) => Limit::perMinute(15)->by($request->user()?->idusuario ?: $request->ip()));

        // CU32: mensajes al asistente virtual por conexión (cada uno puede consumir cuota de la IA).
        RateLimiter::for('asistente', fn (Request $request) => Limit::perMinute((int) config('asistente.mensajes_por_minuto'))
            ->by($request->ip())
            ->response(fn () => response()->json(['message' => Plantillas::MUY_RAPIDO], 429)));

        $this->correoDeRecuperacion();

        $this->cargarModulos();

        // CU32: <x-asistente-virtual /> en las páginas públicas del catálogo.
        Blade::component('busquedaconsulta::CU32_AsistenteVirtual.asistente', 'asistente-virtual');
        Blade::component('busquedaconsulta::CU32_AsistenteVirtual.asesora-vale', 'asesora-vale');
    }

    /** CU3: texto en español del correo con el enlace para recuperar la contraseña. */
    private function correoDeRecuperacion(): void
    {
        ResetPassword::toMailUsing(function ($usuario, string $token) {
            // Si el CU3 definió cómo armar el enlace (por ejemplo, para dejarlo en el log en local), se respeta.
            $url = ResetPassword::$createUrlCallback
                ? call_user_func(ResetPassword::$createUrlCallback, $usuario, $token)
                : route('password.reset', ['token' => $token, 'email' => $usuario->getEmailForPasswordReset()]);

            $minutos = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');

            return (new MailMessage)
                ->subject('Recupera tu contraseña - LIT Inmobiliaria')
                ->greeting('Hola, ' . $usuario->nombre)
                ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
                ->action('Restablecer contraseña', $url)
                ->line("Este enlace vence en {$minutos} minutos.")
                ->line('Si no solicitaste el cambio, ignora este correo: tu contraseña seguirá igual.')
                ->salutation('LIT Inmobiliaria');
        });
    }

    /**
     * Carga automáticamente cada paquete que exista en backend/app/Modules:
     *  - sus rutas:  backend/app/Modules/<Paquete>/routes.php
     *  - sus vistas: view('<paquete>::<CU>.<vista>')  → frontend/<Paquete>/<CU>/<vista>.blade.php
     * Ejemplo: view('autentificacionseguridad::CU1_IniciarSesion.login')
     */
    private function cargarModulos(): void
    {
        // El frontend vive en la carpeta hermana de backend (ver también config/view.php).
        $frontend = dirname(base_path()) . DIRECTORY_SEPARATOR . 'frontend';

        foreach (glob(app_path('Modules/*'), GLOB_ONLYDIR) as $carpeta) {
            View::addNamespace(strtolower(basename($carpeta)), $frontend . DIRECTORY_SEPARATOR . basename($carpeta));

            if (file_exists($carpeta . '/routes.php')) {
                Route::middleware(['web', VerificarCuentaActiva::class])->group($carpeta . '/routes.php');
            }
        }
    }
}
