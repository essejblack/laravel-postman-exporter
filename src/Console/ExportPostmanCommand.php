<?php

namespace Ehsan\PostmanExporter\Console;

use Ehsan\PostmanExporter\Postman\PostmanCollectionBuilder;
use Ehsan\PostmanExporter\RouteScanner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportPostmanCommand extends Command
{
    protected $signature = 'postman:exporter 
        {--output= : Output JSON path}
        {--pretty : Pretty print JSON}';

    protected $description = 'Export Laravel routes and validation parameters as a Postman collection';

    public function handle(RouteScanner $scanner, PostmanCollectionBuilder $builder): int
    {
        $routes = $scanner->scan();

        $collection = $builder->build($routes);

        $json = json_encode(
            $collection,
            $this->option('pretty')
                ? JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                : JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        if ($json === false) {
            $this->error('Failed to encode Postman collection JSON.');
            return self::FAILURE;
        }

        $output = $this->option('output') ?: config('postman-exporter.output');

        File::ensureDirectoryExists(dirname($output));
        File::put($output, $json);

        $this->info("Postman collection exported:");
        $this->line($output);

        return self::SUCCESS;
    }
}