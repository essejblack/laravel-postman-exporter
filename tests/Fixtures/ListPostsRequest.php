<?php

namespace Ehsan\PostmanExporter\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;

class ListPostsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['required', 'integer'],
            'search' => ['nullable', 'string'],
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer'],
        ];
    }
}
