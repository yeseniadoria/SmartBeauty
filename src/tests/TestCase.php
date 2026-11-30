<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Las pruebas deben usar SQLite en memoria (definido en `phpunit.xml`).
     *
     * Salvaguarda: si la conexión por defecto no es SQLite (por ejemplo, por
     * una configuración cacheada con MySQL), `RefreshDatabase` ejecutaría
     * `migrate:fresh` contra la base de datos de desarrollo y la vaciaría.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app['config']->get('database.default') !== 'sqlite') {
            throw new RuntimeException(
                'Las pruebas deben ejecutarse con SQLite en memoria (revisa phpunit.xml). '.
                'Conexión actual: "'.$app['config']->get('database.default').'". '.
                'Si persiste, ejecuta `php artisan config:clear`.'
            );
        }

        return $app;
    }
}
