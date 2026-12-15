<?php

declare(strict_types=1);

namespace App\Observability\Infrastructure\Http;

use App\Observability\Infrastructure\Prometheus\PrometheusMetrics;
use Prometheus\RenderTextFormat;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MetricsController
{
    public function __construct(
        private readonly PrometheusMetrics $metrics,
    ) {
    }

    #[Route('/metrics', name: 'metrics', methods: ['GET'])]
    public function __invoke(): Response
    {
        try {
            $body = $this->metrics->render();
        } catch (\Throwable $exception) {
            throw new ServiceUnavailableHttpException(null, 'Metrics are unavailable.', $exception);
        }

        return new Response($body, Response::HTTP_OK, [
            'Content-Type' => RenderTextFormat::MIME_TYPE,
            'Cache-Control' => 'no-store',
        ]);
    }
}
