<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ProductPageNotFoundTest extends WebTestCase
{
    public function testAnUnknownProductSlugAnswersNotFound(): void
    {
        $client = static::createClient();
        $repository = $this->createStub(ProductRepositoryInterface::class);
        $repository->method('findBySlug')->willReturn(null);
        static::getContainer()->set(ProductRepositoryInterface::class, $repository);

        $client->request('GET', '/product/does-not-exist');

        self::assertResponseStatusCodeSame(404);
    }

    public function testAnUnparseableProductSlugAnswersNotFound(): void
    {
        $client = static::createClient();

        $client->request('GET', '/product/---');

        self::assertResponseStatusCodeSame(404);
    }
}
