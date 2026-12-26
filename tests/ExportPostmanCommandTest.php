<?php

namespace Ehsan\PostmanExporter\Tests;

use Ehsan\PostmanExporter\Tests\Fixtures\PostController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

class ExportPostmanCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/postman-exporter-' . uniqid();

        Route::get('api/posts/{post}', [PostController::class, 'show']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_it_writes_the_collection_to_the_configured_path(): void
    {
        $path = $this->directory . '/nested/collection.json';
        config()->set('postman-exporter.output', $path);

        $this->artisan('postman:exporter')->assertSuccessful();

        $this->assertArrayHasKey(
            '[GET] api/posts/{post}',
            $this->requests(json_decode(File::get($path), true)['item'])
        );
    }

    /** Regression: a single closure route used to abort the whole export. */
    public function test_closure_routes_do_not_abort_the_export(): void
    {
        Route::get('api/user', fn () => null);

        $path = $this->directory . '/collection.json';

        $this->artisan('postman:exporter', ['--output' => $path])->assertSuccessful();

        $this->assertSame(
            ['[GET] api/posts/{post}', '[GET] api/user'],
            array_keys($this->requests(json_decode(File::get($path), true)['item']))
        );
    }

    public function test_output_and_pretty_options(): void
    {
        $path = $this->directory . '/pretty.json';

        $this->artisan('postman:exporter', ['--output' => $path, '--pretty' => true])->assertSuccessful();

        $this->assertStringStartsWith("{\n    \"info\"", File::get($path));
    }
}
