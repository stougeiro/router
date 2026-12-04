<?php declare(strict_types=1);

use Bench\Support\BenchController;

return [
    '/users' => BenchController::class,
    '/users/{id:num}' => [BenchController::class => 'users.show'],
    '/posts/{slug:slug}' => [BenchController::class => 'posts.show'],
    '/health' => BenchController::class,
];
