<?php declare(strict_types=1);

use STDW\Cache\Cache;
use STDW\Cache\CacheConfig;
use STDW\Http\Request;
use STDW\Http\Router\RouteCollection;
use STDW\Http\Router\Router;

function opsPerSecond(Closure $work, int $iterations = 1000): float
{
    $work();

    $start = hrtime(true);

    for ($i = 0; $i < $iterations; $i++) {
        $work($i);
    }

    $elapsed = (hrtime(true) - $start) / 1e9;

    return $iterations / max($elapsed, 1e-9);
}

beforeEach(function () {
    $this->cache = new Cache(new CacheConfig([
        'handler' => 'file',
        'storage' => TMPDIR,
        'associative' => true,
    ]));
    $this->cache->clear();
    $this->file = __DIR__ . '/../Unit/stubs/routes.php';
});

it('loads routes above 100 ops/s', function () {
    $cache = $this->cache;
    $file = $this->file;

    $ops = opsPerSecond(function () use ($cache, $file): void {
        $cache->clear();
        (new RouteCollection($cache))->load($file);
    }, 100);

    expect($ops)->toBeGreaterThan(100);
});

it('matches static routes above 5k ops/s', function () {
    $collection = new RouteCollection($this->cache);
    $collection->load($this->file);
    $router = new Router($collection, $this->cache, false);

    $_SERVER['REQUEST_URI'] = '/users';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $request = new Request();

    $ops = opsPerSecond(fn (): mixed => $router->match($request));

    expect($ops)->toBeGreaterThan(5000);
});

it('matches dynamic routes above 5k ops/s', function () {
    $collection = new RouteCollection($this->cache);
    $collection->load($this->file);
    $router = new Router($collection, $this->cache, false);

    $_SERVER['REQUEST_URI'] = '/users/123';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $request = new Request();

    $ops = opsPerSecond(fn (): mixed => $router->match($request));

    expect($ops)->toBeGreaterThan(5000);
});

it('generates URLs above 5k ops/s', function () {
    $collection = new RouteCollection($this->cache);
    $collection->load($this->file);

    $ops = opsPerSecond(fn (): string => $collection->generate('users.show', ['id' => 123]));

    expect($ops)->toBeGreaterThan(5000);
});

it('matches among many dynamic routes above 1000 ops/s', function () {
    $routes = [];

    for ($i = 0; $i < 100; $i++) {
        $routes["/route{$i}/{id:num}"] = App\Controllers\StubController::class;
    }

    $file = TMPDIR . '/many-dynamic-routes.php';
    file_put_contents($file, '<?php return ' . var_export($routes, true) . ';');

    $collection = new RouteCollection($this->cache);
    $collection->load($file);
    $router = new Router($collection, $this->cache, false);

    $_SERVER['REQUEST_URI'] = '/route50/123';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $request = new Request();

    $ops = opsPerSecond(fn (): mixed => $router->match($request));

    expect($ops)->toBeGreaterThan(1000);

    unlink($file);
});
