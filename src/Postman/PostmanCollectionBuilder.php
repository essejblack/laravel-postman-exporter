<?php

namespace Ehsan\PostmanExporter\Postman;

use Illuminate\Support\Str;

class PostmanCollectionBuilder
{
    public function __construct(
        protected SampleValueFactory $sampleValueFactory
    ) {}

    public function build(array $routes): array
    {
        $collection = [
            'info' => [
                'name' => config('postman-exporter.collection.name', 'Laravel API'),
                'description' => config('postman-exporter.collection.description', 'API Documentation'),
                'schema' => config(
                    'postman-exporter.collection.schema',
                    'https://schema.getpostman.com/json/collection/v2.1.0/collection.json'
                ),
            ],
            'item' => [],
            'variable' => config('postman-exporter.variables', []),
        ];

        if (config('postman-exporter.auth.enabled', true)) {
            $collection['auth'] = $this->makeAuth();
        }

        foreach ($routes as $route) {
            $this->pushRoute($collection['item'], $route);
        }

        return $collection;
    }

    protected function makeAuth(): array
    {
        $type = config('postman-exporter.auth.type', 'bearer');

        if ($type === 'bearer') {
            return [
                'type' => 'bearer',
                'bearer' => [
                    [
                        'key' => 'token',
                        'value' => '{{' . config('postman-exporter.auth.token_variable', 'auth_token') . '}}',
                        'type' => 'string',
                    ],
                ],
            ];
        }

        return [
            'type' => 'noauth',
        ];
    }

    protected function pushRoute(array &$items, array $route): void
    {
        $folderSegments = $this->folderSegments($route['uri']);

        $current = &$items;

        foreach ($folderSegments as $folderName) {
            $index = $this->findFolderIndex($current, $folderName);

            if ($index === null) {
                $current[] = [
                    'name' => $folderName,
                    'item' => [],
                ];

                $index = array_key_last($current);
            }

            $current = &$current[$index]['item'];
        }

        $current[] = $this->makeItem($route);
    }

    protected function folderSegments(string $uri): array
    {
        $segments = explode('/', trim($uri, '/'));

        $ignored = config('postman-exporter.ignored_folder_segments', [
            'api',
        ]);

        $folders = [];

        foreach ($segments as $index => $segment) {
            // Ignore route parameters like {node}, {attendance}, {user}
            if ($this->isRouteParameter($segment)) {
                continue;
            }

            // Ignore root segments like "api"
            if (in_array($segment, $ignored, true)) {
                continue;
            }

            /*
             * If this static segment comes immediately after a route parameter,
             * it is usually an action, not a resource folder:
             *
             * /attendances/{attendance}/status
             * /attendances/{attendance}/update-by-type
             * /attendances/{attendance}/delete-by-type
             *
             * So do NOT create folders named status/update-by-type/delete-by-type.
             */
            $previous = $segments[$index - 1] ?? null;

            if ($previous && $this->isRouteParameter($previous)) {
                continue;
            }

            $folders[] = $segment;
        }

        return $folders;
    }

    protected function isRouteParameter(string $segment): bool
    {
        return (bool) preg_match('/^\{[^}]+\}$/', $segment);
    }

    protected function makeItem(array $route): array
    {
        $method = strtoupper($route['method']);
        $uri = $route['uri'];

        $body = $this->makeBody($route['validation']);
        $url = $this->makeUrl($uri, $route['parameters']);

        $request = [
            'method' => $method,
            'header' => config('postman-exporter.headers', []),
            'url' => $url,
        ];

        if ($body !== [] && ! in_array($method, ['GET', 'HEAD', 'DELETE'], true)) {
            $request['body'] = [
                'mode' => 'raw',
                'raw' => json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'options' => [
                    'raw' => [
                        'language' => 'json',
                    ],
                ],
            ];
        }

        return [
            'name' => '[' . $method . '] ' . $uri,
            'request' => $request,
        ];
    }

    protected function makeUrl(string $uri, array $parameters): array
    {
        $rawUri = preg_replace('/\{([^}]+)\}/', ':$1', $uri);

        $path = array_map(function (string $segment) {
            if (preg_match('/^\{([^}]+)\}$/', $segment, $matches)) {
                return ':' . $matches[1];
            }

            return $segment;
        }, explode('/', trim($uri, '/')));

        $variables = [];

        foreach ($parameters as $parameter) {
            $variables[] = [
                'key' => $parameter,
                'value' => (string) $this->sampleRouteParameter($parameter),
            ];
        }

        $url = [
            'raw' => '{{' . config('postman-exporter.base_url_variable', 'base_url') . '}}/' . $rawUri,
            'host' => [
                '{{' . config('postman-exporter.base_url_variable', 'base_url') . '}}',
            ],
            'path' => $path,
        ];

        if ($variables !== []) {
            $url['variable'] = $variables;
        }

        return $url;
    }

    protected function makeBody(array $validation): array
    {
        $body = [];

        foreach ($validation as $field => $rules) {
            data_set(
                $body,
                str_replace('*', '0', $field),
                $this->sampleValueFactory->make($field, $rules)
            );
        }

        return $body;
    }

    protected function sampleRouteParameter(string $parameter): mixed
    {
        return config("postman-exporter.route_parameter_samples.$parameter", 1);
    }

    protected function findFolderIndex(array $items, string $name): ?int
    {
        foreach ($items as $index => $item) {
            if (($item['name'] ?? null) === $name && isset($item['item'])) {
                return $index;
            }
        }

        return null;
    }
}
