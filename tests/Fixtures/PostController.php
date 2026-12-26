<?php

namespace Ehsan\PostmanExporter\Tests\Fixtures;

class PostController
{
    public function index(ListPostsRequest $request) {}

    public function store(StorePostRequest $request) {}

    public function show(int $post) {}

    public function update(UpdatePostRequest $request, int $post) {}

    public function union(StorePostRequest|ListPostsRequest $request, int|string $value) {}

    public function broken(BrokenRequest $request) {}
}
