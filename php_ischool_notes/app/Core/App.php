<?php

declare(strict_types=1);

namespace ISchoolNotes\Core;

use PDO;

final class App
{
    private Router $router;

    public function __construct(private readonly array $config)
    {
        $this->router = new Router();
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->config;

        foreach ($segments as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function db(): PDO
    {
        return Database::connect($this->config('database'));
    }

    public function run(): void
    {
        $this->router->dispatch(new Request(), $this);
    }
}
