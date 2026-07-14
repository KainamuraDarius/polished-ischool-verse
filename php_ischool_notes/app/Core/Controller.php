<?php

declare(strict_types=1);

namespace ISchoolNotes\Core;

abstract class Controller
{
    public function __construct(protected readonly App $app)
    {
    }

    protected function view(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        Response::html(View::render($view, $data, $layout));
    }

    protected function redirect(string $path): void
    {
        Response::redirect($path);
    }
}
