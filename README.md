# Laravel Postman Exporter

[![Tests](https://github.com/essejblack/laravel-postman-exporter/actions/workflows/tests.yml/badge.svg)](https://github.com/essejblack/laravel-postman-exporter/actions/workflows/tests.yml)

Export Laravel API routes and FormRequest validation rules as a Postman Collection v2.1 JSON file.

## Installation

```bash
composer require essejblack/laravel-postman-exporter
```

### Publish Config
```
php artisan vendor:publish --tag=postman-exporter-config
```

### Usage
```
php artisan postman:exporter --pretty
```

The collection will be exported to:
```
storage/app/postman/api_collection.json
```

### Example

Given this route and form request:

```php
Route::post('posts', [PostController::class, 'store']); // routes/api.php

class StorePostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author_email' => ['required', 'email'],
            'category_id' => ['required', 'integer'],
            'published' => ['boolean'],
            'tags' => ['array'],
            'tags.*' => ['string'],
        ];
    }
}
```

the collection gets a ready-to-send `POST {{base_url}}/api/posts` request with this body:

```json
{
    "title": "sample_text",
    "author_email": "user@example.com",
    "category_id": 1,
    "published": false,
    "tags": [
        "sample_text"
    ]
}
```

For `GET` and `DELETE` routes, the fields become query parameters instead, and optional ones are unchecked.

### Features
- Export Laravel API routes
- Export route parameters as Postman variables
- Extract FormRequest validation rules
- Generate sample request bodies
- Configure default values from published config
- Bearer token collection auth
- Postman Collection v2.1 output

### Config
After publishing the config file, edit:
```
config/postman-exporter.php
```

You can configure:
- collection name
- base URL
- auth token variable
- default headers
- route parameter samples
- request body sample values
- excluded routes
- PUT/PATCH behavior

### Testing
```
composer test
```

### License
MIT