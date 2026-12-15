<?php

declare(strict_types=1);

namespace App\Observability\Infrastructure\Prometheus;

use Prometheus\CollectorRegistry;
use Prometheus\Storage\InMemory;
use Prometheus\Storage\Redis;

final class CollectorRegistryFactory
{
    public function __construct(
        private readonly string $redisUrl,
        private readonly string $storage,
    ) {
    }

    public function create(): CollectorRegistry
    {
        if ($this->storage === 'memory') {
            return new CollectorRegistry(new InMemory(), false);
        }

        $options = $this->redisOptions($this->redisUrl);
        Redis::setPrefix('HV_');

        return new CollectorRegistry(new Redis($options), false);
    }

    /**
     * @return array{host: string, port: int, timeout: float, read_timeout: string, user?: string, password?: string, database?: int}
     */
    private function redisOptions(string $redisUrl): array
    {
        $parts = parse_url($redisUrl);
        if (!is_array($parts) || !isset($parts['host']) || $parts['host'] === '') {
            throw new \InvalidArgumentException('REDIS_URL must be a Redis URL with a host, for example redis://redis:6379.');
        }

        $options = [
            'host' => $parts['host'],
            'port' => $parts['port'] ?? 6379,
            'timeout' => 0.1,
            'read_timeout' => '1',
        ];

        if (isset($parts['user']) && $parts['user'] !== '') {
            $options['user'] = rawurldecode($parts['user']);
        }

        if (isset($parts['pass']) && $parts['pass'] !== '') {
            $options['password'] = rawurldecode($parts['pass']);
        }

        if (isset($parts['path']) && preg_match('#^/(\d+)$#', $parts['path'], $matches) === 1) {
            $options['database'] = (int) $matches[1];
        }

        return $options;
    }
}
