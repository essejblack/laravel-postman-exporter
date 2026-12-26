<?php

namespace Ehsan\PostmanExporter\Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;
use RuntimeException;

class BrokenRequest extends FormRequest
{
    public function rules(): array
    {
        throw new RuntimeException('Rules need a real database.');
    }
}
