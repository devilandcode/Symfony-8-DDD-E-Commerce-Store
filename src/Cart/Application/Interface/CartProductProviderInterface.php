<?php

declare(strict_types=1);

namespace App\Cart\Application\Interface;

use App\Cart\Application\FrontUseCases\Output\CartProductDTO;
use App\Cart\Domain\Entity\Cart;

interface CartProductProviderInterface
{
    /**
     * @return array<int, CartProductDTO> indexed by product id
     */
    public function findInCart(Cart $cart): array;
}
