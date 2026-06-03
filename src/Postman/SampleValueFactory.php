<?php

namespace Ehsan\PostmanExporter\Postman;

use Illuminate\Support\Str;

class SampleValueFactory
{
    public function make(string $field, array $rules): mixed
    {
        $configuredValue = config("postman-exporter.field_samples.$field");

        if ($configuredValue !== null) {
            return $configuredValue;
        }

        $rulesString = implode('|', $rules);

        return $this->defaultValue($field, $rulesString);
    }

    protected function defaultValue(string $field, string $rulesString): mixed
    {
        if (str_contains($field, 'password')) {
            return 'Password@123';
        }

        if (str_contains($field, 'email')) {
            return 'user@example.com';
        }

        if (
            str_contains($field, 'cell') ||
            str_contains($field, 'phone') ||
            str_contains($field, 'mobile')
        ) {
            return '09121234567';
        }

        if (str_contains($rulesString, 'integer')) {
            return 1;
        }

        if (str_contains($rulesString, 'numeric')) {
            return 100;
        }

        if (str_contains($rulesString, 'boolean')) {
            return false;
        }

        if (str_contains($rulesString, 'array')) {
            return [];
        }

        if (str_contains($rulesString, 'date_format:Y-m-d H:i:s')) {
            return '2026-06-03 12:00:00';
        }

        if (str_contains($rulesString, 'date')) {
            return '2026-06-03';
        }

        if (str_contains($rulesString, 'image') || str_contains($rulesString, 'file')) {
            return 'sample.jpg';
        }

        if (Str::endsWith($field, '_id')) {
            return 1;
        }

        return 'sample_text';
    }
}
