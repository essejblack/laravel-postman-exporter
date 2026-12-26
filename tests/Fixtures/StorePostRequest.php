<?php

namespace Ehsan\PostmanExporter\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'email' => ['required', 'email'],
            'category_id' => ['required', Rule::exists('categories', 'id')],
            'views' => ['integer'],
            'published' => ['boolean'],
            'publish_at' => ['date_format:Y-m-d H:i:s'],
            'tags' => ['array'],
            'tags.*' => ['string'],
            'author.name' => ['required', 'string'],
        ];
    }
}
