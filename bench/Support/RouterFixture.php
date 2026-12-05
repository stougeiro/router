<?php declare(strict_types=1);

namespace Bench\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use STDW\Cache\Cache;
use STDW\Cache\CacheConfig;
use STDW\Http\Router\RouteCollection;
use STDW\Http\Router\Router;

final class RouterFixture
{
    public function __construct(
        public readonly string $dir,
        public readonly ?Cache $cache,
        public readonly RouteCollection $collection,
        public readonly Router $router,
    ) { }


    public static function create(
        string $handler = 'file',
        bool $useCache = false,
        bool $load = true,
    ): self {
        $dir = sys_get_temp_dir() . '/stougeiro_router_bench_' . uniqid('', true);
        mkdir($dir, 0700, true);

        $cache = $useCache
            ? new Cache(new CacheConfig([
                'handler' => $handler,
                'storage' => $dir,
                'associative' => true,
            ]))
            : null;
        $cache?->clear();
        $collection = new RouteCollection($cache);

        if ($load) {
            $collection->load(__DIR__ . '/routes.php');
        }

        return new self($dir, $cache, $collection, new Router($collection, $cache));
    }

    public function cleanup(): void
    {
        $this->cache?->clear();

        if ( ! is_dir($this->dir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($this->dir);
    }
}
