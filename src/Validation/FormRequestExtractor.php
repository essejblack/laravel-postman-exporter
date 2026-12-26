<?php

namespace Ehsan\PostmanExporter\Validation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use ReflectionMethod;
use Throwable;

class FormRequestExtractor
{
    public function extract(Route $route): array
    {
        $rules = [];

        foreach ($this->formRequestClasses($route) as $class) {
            try {
                $request = $this->makeRequest($class, $route);

                $requestRules = $request->rules();

                $rules = array_replace(
                    $rules,
                    $this->normalizeRules($requestRules)
                );
            } catch (Throwable $e) {
                if (config('postman-exporter.debug', false)) {
                    logger()->warning('Postman exporter failed to extract FormRequest rules.', [
                        'route' => $route->uri(),
                        'request' => $class,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $rules;
    }

    protected function formRequestClasses(Route $route): array
    {
        $controller = $route->getAction('controller')
            ?: $route->getActionName()
                ?: $route->getAction('uses');

        if (! is_string($controller)) {
            return [];
        }

        if (str_contains($controller, '@')) {
            [$class, $method] = explode('@', $controller);
        } else {
            $class = $controller;
            $method = '__invoke';
        }

        // Closure routes have no controller method to inspect.
        if ($class === 'Closure') {
            return [];
        }

        if (! class_exists($class) || ! method_exists($class, $method)) {
            return [];
        }

        $reflection = new ReflectionMethod($class, $method);
        $requests = [];

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (! $type) {
                continue;
            }

            $typeNames = [];

            if ($type instanceof \ReflectionNamedType) {
                if ($type->isBuiltin()) {
                    continue;
                }

                $typeNames[] = $type->getName();
            } elseif ($type instanceof \ReflectionUnionType) {
                foreach ($type->getTypes() as $unionType) {
                    if ($unionType instanceof \ReflectionNamedType && ! $unionType->isBuiltin()) {
                        $typeNames[] = $unionType->getName();
                    }
                }
            } else {
                continue;
            }

            foreach (array_unique($typeNames) as $requestClass) {
                if (! class_exists($requestClass)) {
                    continue;
                }

                if (is_subclass_of($requestClass, FormRequest::class)) {
                    $requests[] = $requestClass;
                }
            }
        }

        return array_values(array_unique($requests));
    }

    protected function makeRequest(string $class, Route $route): FormRequest
    {
        /** @var FormRequest $request */
        $request = $class::create(
            '/' . ltrim($route->uri(), '/'),
            $this->firstMethod($route)
        );

        $request->setContainer(app());

        if (method_exists($request, 'setRedirector') && app()->bound('redirect')) {
            $request->setRedirector(app('redirect'));
        }

        $parameters = $this->fakeRouteParameters($route);

        $request->setRouteResolver(function () use ($parameters) {
            return new class($parameters) {
                public function __construct(
                    protected array $parameters
                ) {}

                public function parameter(string $key, mixed $default = null): mixed
                {
                    return $this->parameters[$key] ?? $default;
                }

                public function parameters(): array
                {
                    return $this->parameters;
                }
            };
        });

        $request->setUserResolver(function () {
            return (object) [
                'id' => 1,
            ];
        });

        return $request;
    }

    protected function fakeRouteParameters(Route $route): array
    {
        $parameters = [];

        foreach ($this->extractUriParameters($route->uri()) as $parameter) {
            $value = config("postman-exporter.route_parameter_samples.$parameter", 1);

            $parameters[$parameter] = $this->fakeRouteModel($value);
        }

        return $parameters;
    }

    protected function fakeRouteModel(mixed $value): object
    {
        return new class($value) {
            public mixed $id;

            public function __construct(mixed $value)
            {
                $this->id = is_numeric($value) ? (int) $value : $value;
            }

            public function getKey(): mixed
            {
                return $this->id;
            }

            public function __toString(): string
            {
                return (string) $this->id;
            }
        };
    }

    protected function extractUriParameters(string $uri): array
    {
        preg_match_all('/\{([^}]+)\}/', $uri, $matches);

        return array_map(
            fn (string $parameter) => rtrim($parameter, '?'),
            $matches[1] ?? []
        );
    }

    protected function firstMethod(Route $route): string
    {
        $methods = array_values(array_diff($route->methods(), ['HEAD']));

        return $methods[0] ?? 'GET';
    }

    protected function normalizeRules(array $rules): array
    {
        $normalized = [];

        foreach ($rules as $field => $ruleSet) {
            if (is_string($ruleSet)) {
                $normalized[$field] = explode('|', $ruleSet);
                continue;
            }

            if (is_array($ruleSet)) {
                $normalized[$field] = array_map(function ($rule) {
                    if (is_string($rule)) {
                        return $rule;
                    }

                    if (is_object($rule)) {
                        return class_basename($rule);
                    }

                    return (string) $rule;
                }, $ruleSet);

                continue;
            }

            $normalized[$field] = [(string) $ruleSet];
        }

        return $normalized;
    }
}
