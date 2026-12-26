<?php

namespace Ehsan\PostmanExporter\Tests;

use Ehsan\PostmanExporter\RouteScanner;
use Ehsan\PostmanExporter\Tests\Fixtures\PostController;
use Illuminate\Support\Facades\Route;

class RouteScannerTest extends TestCase
{
    private function scanned(): array
    {
        return array_map(
            fn (array $route) => $route['method'] . ' ' . $route['uri'],
            $this->app->make(RouteScanner::class)->scan()
        );
    }

    public function test_it_includes_api_routes_and_skips_web_routes(): void
    {
        Route::get('api/posts', [PostController::class, 'show']);
        Route::get('v1/posts', [PostController::class, 'show'])->middleware('api');
        Route::get('dashboard', [PostController::class, 'show']);

        $this->assertSame(['GET api/posts', 'GET v1/posts'], $this->scanned());
    }

    public function test_excluded_uri_patterns_are_skipped(): void
    {
        config()->set('postman-exporter.exclude_uri_patterns', ['api/internal/*']);

        Route::get('api/posts', [PostController::class, 'show']);
        Route::get('api/internal/stats', [PostController::class, 'show']);

        $this->assertSame(['GET api/posts'], $this->scanned());
    }

    public function test_put_patch_routes_are_exported_once_unless_split(): void
    {
        Route::match(['PUT', 'PATCH'], 'api/posts/{post}', [PostController::class, 'show']);

        $this->assertSame(['PUT api/posts/{post}'], $this->scanned());

        config()->set('postman-exporter.split_put_patch', true);

        $this->assertSame(['PUT api/posts/{post}', 'PATCH api/posts/{post}'], $this->scanned());
    }
}
