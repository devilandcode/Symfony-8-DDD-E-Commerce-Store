<?php

declare(strict_types=1);

namespace App\Observability\Infrastructure\Prometheus;

use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;
use Psr\Log\LoggerInterface;

final class PrometheusMetrics
{
    private const NAMESPACE = 'hv';

    /** @var list<float> */
    private const DURATION_BUCKETS = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0];

    private ?CollectorRegistry $registry = null;

    public function __construct(
        private readonly CollectorRegistryFactory $registries,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function recordHttpRequest(string $method, string $route, int $statusCode, float $durationSeconds): void
    {
        try {
            $registry = $this->registry();
            $registry->getOrRegisterCounter(
                self::NAMESPACE,
                'http_requests_total',
                'Total number of HTTP requests.',
                ['method', 'route', 'status'],
            )->inc([$method, $route, (string) $statusCode]);

            $registry->getOrRegisterHistogram(
                self::NAMESPACE,
                'http_request_duration_seconds',
                'HTTP request duration in seconds.',
                ['method', 'route'],
                self::DURATION_BUCKETS,
            )->observe($durationSeconds, [$method, $route]);
        } catch (\Throwable $exception) {
            $this->logger->warning('HTTP metrics were not recorded.', ['exception' => $exception]);
        }
    }

    public function render(): string
    {
        return (new RenderTextFormat())->render($this->registry()->getMetricFamilySamples());
    }

    private function registry(): CollectorRegistry
    {
        return $this->registry ??= $this->registries->create();
    }
}
