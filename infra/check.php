<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$db = new PDO(
    'pgsql:host='.getenv('DB_HOST').';dbname='.getenv('DB_DATABASE'),
    getenv('DB_USERNAME'),
    getenv('DB_PASSWORD'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$distance = $db->query("SELECT '[1,0]'::vector <-> '[4,4]'::vector")->fetchColumn();
if ((string) $distance !== '5') {
    throw new RuntimeException('Distância vetorial inesperada.');
}
echo "PostgreSQL e pgvector OK\n";

$redis = new Redis();
$redis->connect(getenv('REDIS_HOST'), 6379, 3);
$key = 'buscamoda:check:'.bin2hex(random_bytes(12));
if (!$redis->setex($key, 30, 'ok') || $redis->get($key) !== 'ok') {
    throw new RuntimeException('Falha de escrita ou leitura no Redis.');
}
$redis->del($key);
echo "Redis OK\n";

foreach (['private', 'public'] as $disk) {
    $file = __DIR__.'/../storage/app/'.$disk.'/'.bin2hex(random_bytes(12));
    try {
        if (file_put_contents($file, 'ok') !== 2 || file_get_contents($file) !== 'ok') {
            throw new RuntimeException("Falha de armazenamento em $disk.");
        }
    } finally {
        if (is_file($file)) {
            unlink($file);
        }
    }
    echo "Storage $disk OK\n";
}
