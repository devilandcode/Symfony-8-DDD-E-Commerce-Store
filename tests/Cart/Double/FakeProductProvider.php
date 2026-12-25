<?php

declare(strict_types=1);

namespace App\Tests\Cart\Double;

use App\Cart\Application\FrontUseCases\Output\PurchasableProductDTO;
use App\Cart\Application\Interface\PurchasableProductProviderInterface;

final readonly class FakeProductProvider implements PurchasableProductProviderInterface
{
    /**
     * @param array<int, PurchasableProductDTO>      $products
     * @param array<int, PurchasableProductDTO>|null $lockedProducts
     */
    public function __construct(
        private array $products,
        private ?array $lockedProducts = null,
    ) {
    }

    public function find(int $productId): ?PurchasableProductDTO
    {
        return $this->products[$productId] ?? null;
    }

    public function lock(int $productId): ?PurchasableProductDTO
    {
        $products = $this->lockedProducts ?? $this->products;

        return $products[$productId] ?? null;
    }
}
