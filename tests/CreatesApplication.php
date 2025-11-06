<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // For tests, use in-memory sqlite to avoid external DB requirements
        if ($app->environment('testing')) {
            $config = $app['config'];
            $config->set('database.default', 'sqlite');
            $config->set('database.connections.sqlite.database', ':memory:');
        }

        return $app;
    }
}
