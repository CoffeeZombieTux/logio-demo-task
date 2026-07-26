<?php

declare(strict_types=1);

use App\Cache\FileCache;
use App\Controller\ProductController;
use App\Counter\FileCounter;
use App\Driver\FakeElasticSearchDriver;
use App\Driver\FakeMysqlDriver;
use App\Repository\ElasticSearchProductRepository;
use App\Repository\MysqlProductRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

$config = require dirname(__DIR__) . '/config/config.php';

$repository = match ($config['driver']) {
    'mysql'         => new MysqlProductRepository(new FakeMysqlDriver()),
    'elasticsearch' => new ElasticSearchProductRepository(new FakeElasticSearchDriver()),
    default         => throw new InvalidArgumentException(
        sprintf('Unknown driver "%s"', $config['driver']),
    ),
};

$cache = match ($config['cache']['type']) {
    'file'  => new FileCache($config['cache']['directory']),
    default => throw new InvalidArgumentException(
        sprintf('Unknown cache type "%s"', $config['cache']['type']),
    ),
};

$counter = match ($config['counter']['type']) {
    'file'  => new FileCounter($config['counter']['path']),
    default => throw new InvalidArgumentException(
        sprintf('Unknown counter type "%s"', $config['counter']['type']),
    ),
};

$controller = new ProductController($repository, $cache, $counter);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

header('Content-Type: application/json');

// Route: /product/{id}
if (preg_match('#^/product/([A-Za-z0-9_.-]{1,64})$#', $path, $m)) {
    try {
        echo $controller->detail($m[1]);
    } catch (Throwable $e) {
        error_log((string) $e);
        http_response_code(500);
        echo json_encode(['error' => 'Internal server error.']);
    }
    exit;
}

// Our route, but the id segment is malformed.
if (str_starts_with($path, '/product/')) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid product id.']);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Not found.']);
