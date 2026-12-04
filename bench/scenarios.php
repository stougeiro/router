<?php declare(strict_types=1);

use Bench\Support\RouterFixture;
use STDW\Bench\Scenario;
use STDW\Http\Request;
use STDW\Http\Router\RouteCollection;
use STDW\Http\Router\Router;

$routes = __DIR__ . '/Support/routes.php';

$request = static function (string $uri): Request {
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['REQUEST_METHOD'] = 'GET';

    return new Request();
};

return [
    'router.load.file' => Scenario::make(
        iterations: 1,
        samples: 5,
        warmup: 0,
        setup: static function () use ($routes): array {
            $fixture = RouterFixture::create(load: false);
            $file = $fixture->dir . '/routes.php';

            if ( ! copy($routes, $file)) {
                throw new RuntimeException('Could not create benchmark routes file');
            }

            return ['fixture' => $fixture, 'file' => $file];
        },
        run: static function (array $state): void {
            (new RouteCollection($state['fixture']->cache))->load($state['file']);
        },
        teardown: static function (array $state): void { $state['fixture']->cleanup(); },
    ),
    'router.load.cache' => Scenario::make(
        iterations: 1000,
        setup: static function () use ($routes): RouterFixture {
            return RouterFixture::create(withCache: true);
        },
        run: static function (RouterFixture $fixture) use ($routes): void {
            (new RouteCollection($fixture->cache))->load($routes);
        },
        teardown: static function (RouterFixture $fixture): void { $fixture->cleanup(); },
    ),
    'router.match.static' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): RouterFixture => RouterFixture::create(),
        run: static fn (RouterFixture $fixture, int $i): mixed => $fixture->router->match($request('/users')),
        teardown: static function (RouterFixture $fixture): void { $fixture->cleanup(); },
    ),
    'router.match.dynamic' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): RouterFixture => RouterFixture::create(),
        run: static fn (RouterFixture $fixture, int $i): mixed => $fixture->router->match($request('/users/123')),
        teardown: static function (RouterFixture $fixture): void { $fixture->cleanup(); },
    ),
    'router.match.miss' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): RouterFixture => RouterFixture::create(),
        run: static fn (RouterFixture $fixture, int $i): mixed => $fixture->router->match($request('/missing/path/here')),
        teardown: static function (RouterFixture $fixture): void { $fixture->cleanup(); },
    ),
    'router.generate' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): RouterFixture => RouterFixture::create(),
        run: static fn (RouterFixture $fixture, int $i): string => $fixture->collection->generate('users.show', ['id' => 123]),
        teardown: static function (RouterFixture $fixture): void { $fixture->cleanup(); },
    ),
    'router.match.many_routes' => Scenario::make(
        iterations: 1000,
        setup: static function (): RouterFixture {
            $routes = [];

            for ($i = 0; $i < 100; $i++) {
                $routes["/route{$i}/{id:num}"] = Bench\Support\BenchController::class;
            }

            $file = sys_get_temp_dir() . '/router_many_' . uniqid('', true) . '.php';
            file_put_contents($file, '<?php return ' . var_export($routes, true) . ';');

            $fixture = RouterFixture::create(load: false);
            $fixture->collection->load($file);
            @unlink($file);

            return $fixture;
        },
        run: static fn (RouterFixture $fixture, int $i): mixed => $fixture->router->match($request('/route50/123')),
        teardown: static function (RouterFixture $fixture): void { $fixture->cleanup(); },
    ),
];
