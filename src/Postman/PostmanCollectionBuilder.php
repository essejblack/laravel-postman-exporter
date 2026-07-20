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

        $stats = $this->collectFolderStats($routes);

        foreach ($routes as $route) {
            $this->pushRoute($collection['item'], $route, $stats);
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

    protected function pushRoute(array &$items, array $route, array $stats): void
    {
        $folderSegments = $this->folderSegments($route['uri'], $stats);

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


    protected function collectFolderStats(array $routes): array
    {
        $exact = [];
        $extended = [];

        foreach ($routes as $route) {
            $segments = $this->staticSegments($route['uri']);

            if ($segments === []) {
                continue;
            }

            $path = implode('/', $segments);
            $exact[$path] = ($exact[$path] ?? 0) + 1;

            array_pop($segments);

            while ($segments !== []) {
                $extended[implode('/', $segments)] = true;
                array_pop($segments);
            }
        }

        return ['exact' => $exact, 'extended' => $extended];
    }

    protected function folderSegments(string $uri, array $stats): array
    {
        $segments = $this->staticSegments($uri);

        if ($segments === []) {
            return [];
        }

        $path = implode('/', $segments);

        $isSharedPath = ($stats['exact'][$path] ?? 0) > 1;
        $hasDeeperRoutes = isset($stats['extended'][$path]);

        if (! $isSharedPath && ! $hasDeeperRoutes) {
            array_pop($segments);
        }

        return $segments;
    }

    protected function staticSegments(string $uri): array
    {
        $ignored = config('postman-exporter.ignored_folder_segments', [
            'api',
        ]);

        $segments = [];

        foreach (explode('/', trim($uri, '/')) as $segment) {
            if ($this->isRouteParameter($segment)) {
                continue;
            }

            if (in_array($segment, $ignored, true)) {
                continue;
            }

            $segments[] = $segment;
        }

        return $segments;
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
