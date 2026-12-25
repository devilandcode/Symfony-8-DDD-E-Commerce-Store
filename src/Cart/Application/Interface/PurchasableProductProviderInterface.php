<?php

declare(strict_types=1);

namespace App\Cart\Application\Interface;

use App\Cart\Application\FrontUseCases\Output\PurchasableProductDTO;

interface PurchasableProductProviderInterface
{
    public function find(int $productId): ?PurchasableProductDTO;

    public function lock(int $productId): ?PurchasableProductDTO;
}
