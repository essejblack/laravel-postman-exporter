<?php

namespace Ehsan\PostmanExporter\Tests;

use Ehsan\PostmanExporter\Tests\Fixtures\PostController;
use Illuminate\Support\Facades\Route;

class PostmanCollectionBuilderTest extends TestCase
{
    public function test_it_describes_the_collection_variables_and_auth(): void
    {
        config()->set('postman-exporter.collection.name', 'Blog API');

        $collection = $this->export();

        $this->assertSame('Blog API', $collection['info']['name']);
        $this->assertStringContainsString('v2.1.0', $collection['info']['schema']);
        $this->assertSame(['base_url', 'auth_token'], array_column($collection['variable'], 'key'));
        $this->assertSame('{{auth_token}}', $collection['auth']['bearer'][0]['value']);
    }

    public function test_auth_can_be_disabled(): void
    {
        config()->set('postman-exporter.auth.enabled', false);

        $this->assertArrayNotHasKey('auth', $this->export());
    }

    public function test_post_requests_get_a_json_body_built_from_the_rules(): void
    {
        Route::post('api/posts', [PostController::class, 'store']);

        $request = $this->requests($this->export()['item'])['[POST] api/posts'];

        $this->assertSame('json', $request['body']['options']['raw']['language']);
        $this->assertSame([
            'title' => 'sample_text',
            'email' => 'user@example.com',
            'category_id' => 1,
            'views' => 1,
            'published' => false,
            'publish_at' => '2026-06-03 12:00:00',
            'tags' => ['sample_text'],
            'author' => ['name' => 'sample_text'],
        ], json_decode($request['body']['raw'], true));
    }

    public function test_configured_field_samples_win_over_generated_values(): void
    {
        config()->set('postman-exporter.field_samples.title', 'Hello');
        Route::post('api/posts', [PostController::class, 'store']);

        $request = $this->requests($this->export()['item'])['[POST] api/posts'];

        $this->assertSame('Hello', json_decode($request['body']['raw'], true)['title']);
    }

    public function test_get_requests_use_query_parameters_and_disable_optional_ones(): void
    {
        Route::get('api/posts', [PostController::class, 'index']);

        $request = $this->requests($this->export()['item'])['[GET] api/posts'];

        $this->assertArrayNotHasKey('body', $request);
        $this->assertSame([
            ['key' => 'page', 'value' => '1', 'disabled' => false],
            ['key' => 'search', 'value' => 'sample_text', 'disabled' => true],
            ['key' => 'ids[0]', 'value' => '1', 'disabled' => true],
        ], $request['url']['query']);
        $this->assertSame('{{base_url}}/api/posts?page=1', $request['url']['raw']);
    }

    public function test_route_parameters_become_path_variables(): void
    {
        config()->set('postman-exporter.route_parameter_samples.post', 42);
        Route::get('api/posts/{post}', [PostController::class, 'show']);

        $url = $this->requests($this->export()['item'])['[GET] api/posts/{post}']['url'];

        $this->assertSame('{{base_url}}/api/posts/:post', $url['raw']);
        $this->assertSame(['api', 'posts', ':post'], $url['path']);
        $this->assertSame([['key' => 'post', 'value' => '42']], $url['variable']);
    }

    public function test_optional_route_parameters_match_their_path_variable(): void
    {
        Route::get('api/archive/{year?}', [PostController::class, 'show']);

        $url = $this->requests($this->export()['item'])['[GET] api/archive/{year?}']['url'];

        $this->assertSame('{{base_url}}/api/archive/:year', $url['raw']);
        $this->assertSame(['api', 'archive', ':year'], $url['path']);
        $this->assertSame('year', $url['variable'][0]['key']);
    }

    public function test_related_routes_share_a_folder_and_single_routes_do_not_get_one(): void
    {
        Route::get('api/posts', [PostController::class, 'index']);
        Route::get('api/posts/{post}', [PostController::class, 'show']);
        Route::get('api/posts/{post}/comments', [PostController::class, 'show']);
        Route::get('api/status', [PostController::class, 'show']);

        $items = $this->export()['item'];

        $this->assertSame(['posts', '[GET] api/status'], array_column($items, 'name'));
        $this->assertSame(
            ['[GET] api/posts', '[GET] api/posts/{post}', '[GET] api/posts/{post}/comments'],
            array_column($items[0]['item'], 'name')
        );
    }
}
