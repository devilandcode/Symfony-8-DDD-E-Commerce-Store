<?php

declare(strict_types=1);

namespace App\Tests\Observability;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MetricsEndpointTest extends WebTestCase
{
    public function testAStorefrontRequestShowsUpOnTheMetricsEndpoint(): void
    {
        $client = static::createClient();
        $client->disableReboot();

        $client->request('GET', '/this-page-is-not-a-route');
        self::assertResponseStatusCodeSame(404);

        $client->request('GET', '/metrics');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'text/plain; version=0.0.4; charset=UTF-8');
        $body = (string) $client->getResponse()->getContent();
        self::assertStringContainsString(
            'hv_http_requests_total{method="GET",route="unmatched",status="404"} 1',
            $body,
        );
        self::assertStringNotContainsString('route="metrics"', $body);
    }
}
