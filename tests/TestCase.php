<?php

namespace Ehsan\PostmanExporter\Tests;

use Ehsan\PostmanExporter\LaravelPostmanExporterServiceProvider;
use Ehsan\PostmanExporter\Postman\PostmanCollectionBuilder;
use Ehsan\PostmanExporter\RouteScanner;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [LaravelPostmanExporterServiceProvider::class];
    }

    /** Scan the registered routes and build the collection, as the command does. */
    protected function export(): array
    {
        return $this->app->make(PostmanCollectionBuilder::class)
            ->build($this->app->make(RouteScanner::class)->scan());
    }

    /** Every request in the collection, keyed by its name, with folders flattened. */
    protected function requests(array $items): array
    {
        $requests = [];

        foreach ($items as $item) {
            $requests += isset($item['item'])
                ? $this->requests($item['item'])
                : [$item['name'] => $item['request']];
        }

        return $requests;
    }
}
