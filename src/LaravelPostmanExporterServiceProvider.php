<?php

namespace Ehsan\PostmanExporter;

use Ehsan\PostmanExporter\Console\ExportPostmanCommand;
use Illuminate\Support\ServiceProvider;

class LaravelPostmanExporterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/postman-exporter.php',
            'postman-exporter'
        );
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/postman-exporter.php' => config_path('postman-exporter.php'),
        ], 'postman-exporter-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ExportPostmanCommand::class,
            ]);
        }
    }
}