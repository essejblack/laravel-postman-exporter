<?php

namespace Ehsan\PostmanExporter\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Reads the bound model and the user while building its rules, as real apps do. */
class UpdatePostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'slug' => ['required', Rule::unique('posts')->ignore($this->route('post')->id)],
            'owner_id' => ['integer', 'in:' . $this->user()->id],
        ];
    }
}
