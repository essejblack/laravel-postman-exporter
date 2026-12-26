<?php

namespace Ehsan\PostmanExporter\Tests;

use Ehsan\PostmanExporter\Tests\Fixtures\PostController;
use Ehsan\PostmanExporter\Validation\FormRequestExtractor;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class FormRequestExtractorTest extends TestCase
{
    private function rulesFor(string $method, string $uri, mixed $action): array
    {
        return $this->app->make(FormRequestExtractor::class)
            ->extract(Route::match([$method], $uri, $action));
    }

    public function test_it_normalizes_string_array_and_object_rules(): void
    {
        $rules = $this->rulesFor('POST', 'api/posts', [PostController::class, 'store']);

        $this->assertSame(['required', 'string', 'max:255'], $rules['title']);
        $this->assertSame(['required', 'email'], $rules['email']);
        $this->assertSame(['required', 'Exists'], $rules['category_id']);
    }

    public function test_rules_may_read_the_route_model_and_the_user(): void
    {
        $rules = $this->rulesFor('PUT', 'api/posts/{post}', [PostController::class, 'update']);

        $this->assertSame(['required', 'Unique'], $rules['slug']);
        $this->assertSame(['integer', 'in:1'], $rules['owner_id']);
    }

    /** Regression: ReflectionUnionType has no isBuiltin() method. */
    public function test_union_typed_parameters_are_supported(): void
    {
        $rules = $this->rulesFor('POST', 'api/union', [PostController::class, 'union']);

        $this->assertArrayHasKey('title', $rules);
        $this->assertArrayHasKey('page', $rules);
    }

    public function test_routes_without_a_form_request_have_no_rules(): void
    {
        $this->assertSame([], $this->rulesFor('GET', 'api/posts/{post}', [PostController::class, 'show']));
        $this->assertSame([], $this->rulesFor('GET', 'api/closure', fn () => null));
    }

    public function test_a_failing_form_request_is_skipped_and_logged_in_debug_mode(): void
    {
        config()->set('postman-exporter.debug', true);
        Log::spy();

        $this->assertSame([], $this->rulesFor('POST', 'api/broken', [PostController::class, 'broken']));

        Log::shouldHaveReceived('warning')->once();
    }
}
