<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Twig;

use App\Web\Infrastructure\Money\PriceFormatter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class MoneyExtension extends AbstractExtension
{
    public function __construct(private readonly PriceFormatter $priceFormatter)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('money', $this->priceFormatter->format(...)),
        ];
    }
}
