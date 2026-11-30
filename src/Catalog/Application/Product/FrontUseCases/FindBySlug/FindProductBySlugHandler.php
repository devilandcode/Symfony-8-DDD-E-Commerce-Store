<?php

declare(strict_types=1);

namespace App\Catalog\Application\Product\FrontUseCases\FindBySlug;

use App\Catalog\Application\Product\FrontUseCases\Exception\ProductNotFoundException;
use App\Catalog\Application\Product\FrontUseCases\Output\ViewProductDTO;
use App\Catalog\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Domain\ValueObject\Slug;

final readonly class FindProductBySlugHandler
{
    public function __construct(private ProductRepositoryInterface $productRepository)
    {
    }

    /**
     * @throws ProductNotFoundException
     */
    public function __invoke(Slug $slug): ViewProductDTO
    {
        $product = $this->productRepository->findBySlug($slug);

        if (null === $product || !$product->isVisible()) {
            throw ProductNotFoundException::withSlug($slug->toString());
        }

        return ViewProductDTO::fromProduct($product);
    }
}
