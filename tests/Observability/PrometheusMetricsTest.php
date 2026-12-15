<?php

declare(strict_types=1);

namespace App\Tests\Observability;

use App\Observability\Infrastructure\Http\HttpRequestMetricsListener;
use App\Observability\Infrastructure\Prometheus\CollectorRegistryFactory;
use App\Observability\Infrastructure\Prometheus\PrometheusMetrics;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class PrometheusMetricsTest extends TestCase
{
    public function testHttpRequestIsRenderedInPrometheusTextFormat(): void
    {
        $metrics = $this->metrics();
        $metrics->recordHttpRequest('GET', 'index', 200, 0.12);

        $body = $metrics->render();

        self::assertStringContainsString('hv_http_requests_total{method="GET",route="index",status="200"} 1', $body);
        self::assertStringContainsString('hv_http_request_duration_seconds_count{method="GET",route="index"} 1', $body);
    }

    public function testListenerSkipsTheMetricsRouteAndRecordsTheStorefrontRoute(): void
    {
        $metrics = $this->metrics();
        $listener = new HttpRequestMetricsListener($metrics);
        $kernel = $this->createStub(HttpKernelInterface::class);

        $storefront = Request::create('/cart');
        $storefront->attributes->set('_route', 'cart.index');
        $listener->onRequest(new RequestEvent($kernel, $storefront, HttpKernelInterface::MAIN_REQUEST));
        $listener->onTerminate(new TerminateEvent($kernel, $storefront, new Response('', 200)));

        $scrape = Request::create('/metrics');
        $scrape->attributes->set('_route', 'metrics');
        $listener->onRequest(new RequestEvent($kernel, $scrape, HttpKernelInterface::MAIN_REQUEST));
        $listener->onTerminate(new TerminateEvent($kernel, $scrape, new Response('', 200)));

        $body = $metrics->render();

        self::assertStringContainsString('hv_http_requests_total{method="GET",route="cart.index",status="200"} 1', $body);
        self::assertStringNotContainsString('route="metrics"', $body);
    }

    private function metrics(): PrometheusMetrics
    {
        return new PrometheusMetrics(
            new CollectorRegistryFactory('redis://127.0.0.1:6379', 'memory'),
            new NullLogger(),
        );
    }
}
