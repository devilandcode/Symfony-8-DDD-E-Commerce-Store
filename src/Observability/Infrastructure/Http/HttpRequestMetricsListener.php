<?php

declare(strict_types=1);

namespace App\Observability\Infrastructure\Http;

use App\Observability\Infrastructure\Prometheus\PrometheusMetrics;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

final class HttpRequestMetricsListener
{
    public function __construct(
        private readonly PrometheusMetrics $metrics,
    ) {
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $event->getRequest()->attributes->set('_metrics_started_at', hrtime(true));
    }

    public function onTerminate(TerminateEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $this->routeName($request);
        $startedAt = $request->attributes->get('_metrics_started_at');
        if ($route === null || !is_int($startedAt)) {
            return;
        }

        $this->metrics->recordHttpRequest(
            $request->getMethod(),
            $route,
            $event->getResponse()->getStatusCode(),
            (hrtime(true) - $startedAt) / 1_000_000_000,
        );
    }

    private function routeName(Request $request): ?string
    {
        $route = $request->attributes->get('_route');
        if (!is_string($route) || $route === '') {
            return 'unmatched';
        }

        if ($route === 'metrics' || str_starts_with($route, '_')) {
            return null;
        }

        return $route;
    }
}
