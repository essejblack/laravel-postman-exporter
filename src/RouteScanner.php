<?php

namespace Ehsan\PostmanExporter;

use Ehsan\PostmanExporter\Validation\FormRequestExtractor;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Str;

class RouteScanner
{
    public function __construct(
        protected FormRequestExtractor $formRequestExtractor
    ) {}

    public function scan(): array
    {
        $routes = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! $this->shouldInclude($route)) {
                continue;
            }

            $methods = $this->normalizeMethods($route->methods());

            foreach ($methods as $method) {
                $routes[] = [
                    'method' => $method,
                    'uri' => $route->uri(),
                    'name' => $route->getName(),
                    'action' => $route->getActionName(),
                    'middleware' => $route->gatherMiddleware(),
                    'parameters' => $this->extractUriParameters($route->uri()),
                    'validation' => $this->formRequestExtractor->extract($route),
                ];
            }
        }

        return $routes;
    }

    protected function extractUriParameters(string $uri): array
    {
        preg_match_all('/\{([^}]+)\}/', $uri, $matches);

        return array_map(
            fn (string $parameter) => rtrim($parameter, '?'),
            $matches[1] ?? []
        );
    }

    protected function normalizeMethods(array $methods): array
    {
        $methods = array_values(array_diff($methods, ['HEAD']));

        if (! config('postman-exporter.split_put_patch', false)) {
            if (in_array('PUT', $methods, true) && in_array('PATCH', $methods, true)) {
                return ['PUT'];
            }
        }

        return $methods;
    }

    protected function shouldInclude(Route $route): bool
    {
        $uri = $route->uri();

        foreach (config('postman-exporter.exclude_uri_patterns', []) as $pattern) {
            if (Str::is($pattern, $uri)) {
                return false;
            }
        }

        $includeMiddleware = config('postman-exporter.include_middleware', []);

        if ($includeMiddleware === []) {
            return true;
        }

        $routeMiddleware = $route->gatherMiddleware();

        foreach ($includeMiddleware as $middleware) {
            if (in_array($middleware, $routeMiddleware, true)) {
                return true;
            }
        }

        return Str::startsWith($uri, 'api/');
    }
}
