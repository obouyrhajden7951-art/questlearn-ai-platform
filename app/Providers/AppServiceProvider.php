<?php

namespace App\Providers;

use App\Session\CompatibleArraySessionHandler;
use App\Session\CompatibleCacheBasedSessionHandler;
use App\Session\CompatibleCookieSessionHandler;
use App\Session\CompatibleDatabaseSessionHandler;
use App\Session\CompatibleFileSessionHandler;
use App\Session\CompatibleNullSessionHandler;
use App\Support\E2EDatabaseGuard;
use App\Support\ResourceStorageDisk;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Exam\AIProviderInterface::class,
            \App\Services\Exam\AIProviderService::class
        );
    }

    public function boot(): void
    {
        $this->verifyE2EDatabaseBeforeCommandOrRequest();
        $this->filterSessionHandlerDeprecations();
        $this->registerPhp86CompatibleSessionHandlers();
        $this->registerRateLimiters();
        $this->registerPasswordResetUrl();
    }

    /**
     * Limiteurs nommés configurables (variables d'environnement) :
     * usages normaux jamais bridés, abus IA/upload coupés en 429.
     */
    private function registerRateLimiters(): void
    {
        $byUserOrIp = fn (Request $request) => $request->user()?->getAuthIdentifier()
            ?? $request->user()?->idUtilisateur
            ?? $request->ip();

        RateLimiter::for('ai-chat', fn (Request $request) => Limit::perMinute(
            max(1, (int) env('AI_RATE_LIMIT_PER_MINUTE', 30))
        )->by($byUserOrIp($request)));

        RateLimiter::for('ai-admin', fn (Request $request) => Limit::perMinute(
            max(1, (int) env('AI_ADMIN_RATE_LIMIT_PER_MINUTE', 10))
        )->by($byUserOrIp($request)));

        RateLimiter::for('upload', fn (Request $request) => Limit::perMinute(
            max(1, (int) env('UPLOAD_RATE_LIMIT_PER_MINUTE', 10))
        )->by($byUserOrIp($request)));
    }

    /** URL frontend du lien de réinitialisation envoyé par e-mail. */
    private function registerPasswordResetUrl(): void
    {
        $frontendUrl = rtrim((string) env('FRONTEND_URL', env('APP_URL', 'http://localhost')), '/');
        $this->app['config']->set('app.frontend_url', $frontendUrl);

        ResetPassword::createUrlUsing(fn ($user, string $token) => $frontendUrl
            .'/reset-password?token='.$token.'&email='.urlencode((string) $user->email));
    }

    /** Validate targets before opening MySQL, then verify the server's actual selection. */
    private function verifyE2EDatabaseBeforeCommandOrRequest(): void
    {
        $environment = [];
        foreach (['APP_ENV', 'QUESTLEARN_E2E', 'DB_CONNECTION', 'DB_DATABASE', 'DB_URL'] as $key) {
            $value = getenv($key);
            if ($value === false) {
                $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
            }
            $environment[$key] = $value;
        }

        $normalDisk = getenv('FILESYSTEM_DISK');
        if ($normalDisk === false) {
            $normalDisk = $_ENV['FILESYSTEM_DISK'] ?? $_SERVER['FILESYSTEM_DISK'] ?? 'local';
        }
        ResourceStorageDisk::assertEffectiveSelection(
            $this->app['config']->get('filesystems.default'),
            $environment['APP_ENV'],
            $environment['QUESTLEARN_E2E'],
            $normalDisk,
        );

        if (! E2EDatabaseGuard::isE2EActivationAttempted($environment)) {
            return;
        }

        $config = $this->app['config'];
        E2EDatabaseGuard::assertSafeConfiguration([
            'app' => ['env' => $config->get('app.env')],
            'database' => [
                'default' => $config->get('database.default'),
                'connections' => ['mysql' => $config->get('database.connections.mysql', [])],
            ],
        ], $environment);

        // Prevent Artisan options or application code from resolving another
        // configured connection (including the developer's primary DB).
        $mysqlConfig = $config->get('database.connections.mysql');
        $config->set('database.connections', ['mysql' => $mysqlConfig]);
        $config->set('database.default', 'mysql');

        $actual = DB::connection('mysql')->selectOne('SELECT DATABASE() AS database_name');
        E2EDatabaseGuard::assertActualDatabaseName($actual?->database_name ?? null);
    }

    /**
     * Filtre la seule dépréciation PHP 8.6 émise au chargement des classes
     * parentes du framework (Illuminate\Session\*\*SessionHandler) :
     * « ... implementing SessionHandlerInterface is missing the
     * create_sid()/validateId() method which will be required in PHP 9.0 ».
     *
     * Même avec nos sous-classes compatibles, PHP avertit sur la classe
     * parente au moment de son chargement. Ce filtre intercepte uniquement
     * ce message précis et délègue tout le reste au handler de Laravel
     * (HandleExceptions). À retirer après migration vers Laravel 13.
     */
    private function filterSessionHandlerDeprecations(): void
    {
        $previousHandler = set_error_handler(function (int $severity, string $message, string $file = '', int $line = 0) use (&$previousHandler) {
            // PHP 8.6 émet ces alertes en E_WARNING (pas E_DEPRECATED).
            // Même filtre pour smalot/pdfparser (seul spl_object_hash restant
            // après Laravel 13, non corrigé upstream) : à retirer dès que la
            // bibliothèque publie un correctif.
            if (in_array($severity, [E_WARNING, E_DEPRECATED], true)
                && (str_contains($message, 'SessionHandlerInterface is missing the')
                    || str_contains($message, 'spl_object_hash() is deprecated'))
            ) {
                return true;
            }

            return is_callable($previousHandler)
                ? $previousHandler($severity, $message, $file, $line)
                : false;
        });
    }

    /**
     * Enregistre des handlers de session compatibles PHP 8.6/9.0.
     *
     * Sous PHP 8.6, Laravel 12 lève une exception au chargement des handlers
     * officiels (« ... is missing the create_sid() method which will be
     * required in PHP 9.0 »). Nos sous-classes ajoutent cette méthode
     * (même implémentation que Laravel 13) sans modifier le vendor.
     * À retirer après migration vers Laravel 13.
     */
    private function registerPhp86CompatibleSessionHandlers(): void
    {
        $session = $this->app->make('session');

        // SessionManager::resolve() enveloppe le retour du créateur via
        // buildSession() : les créateurs doivent donc retourner le handler.
        $session->extend('file', fn ($app) => new CompatibleFileSessionHandler(
            $app->make('files'),
            $app['config']->get('session.files'),
            $app['config']->get('session.lifetime')
        ));

        $session->extend('cookie', fn ($app) => new CompatibleCookieSessionHandler(
            $app->make('cookie'),
            $app['config']->get('session.lifetime'),
            $app['config']->get('session.expire_on_close')
        ));

        $session->extend('database', fn ($app) => new CompatibleDatabaseSessionHandler(
            $app->make('db')->connection($app['config']->get('session.connection')),
            $app['config']->get('session.table'),
            $app['config']->get('session.lifetime'),
            $app
        ));

        $session->extend('array', fn ($app) => new CompatibleArraySessionHandler(
            $app['config']->get('session.lifetime')
        ));

        $session->extend('null', fn ($app) => new CompatibleNullSessionHandler);

        foreach (['cache', 'memcached', 'apc', 'dynamodb'] as $driver) {
            $session->extend($driver, fn ($app) => $this->makeCompatibleCacheSessionHandler($app, $driver));
        }

        $session->extend('redis', function ($app) {
            $handler = $this->makeCompatibleCacheSessionHandler($app, 'redis');
            $store = $handler->getCache()->getStore();
            if (method_exists($store, 'setConnection')) {
                $store->setConnection($app['config']->get('session.connection'));
            }

            return $handler;
        });
    }

    private function makeCompatibleCacheSessionHandler($app, string $driver): CompatibleCacheBasedSessionHandler
    {
        $store = $app['config']->get('session.store') ?: $driver;

        return new CompatibleCacheBasedSessionHandler(
            clone $app->make('cache')->store($store),
            $app['config']->get('session.lifetime')
        );
    }

}
