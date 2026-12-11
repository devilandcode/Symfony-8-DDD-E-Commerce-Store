<?php

declare(strict_types=1);

namespace App\Web\Application\CatalogPage\Input;

final readonly class CatalogPageFilters
{
    /**
     * @param list<int> $categoryIds
     * @param list<int> $brandIds
     * @param array<int, list<string>> $characteristicValues
     */
    public function __construct(
        public array $categoryIds = [],
        public array $brandIds = [],
        public array $characteristicValues = [],
        public ?int $minimumPriceMinor = null,
        public ?int $maximumPriceMinor = null,
    ) {
        self::assertPositiveIds($categoryIds, 'Category ids');
        self::assertPositiveIds($brandIds, 'Brand ids');
        self::assertPrice($minimumPriceMinor, 'Minimum price');
        self::assertPrice($maximumPriceMinor, 'Maximum price');
        if (null !== $minimumPriceMinor && null !== $maximumPriceMinor && $minimumPriceMinor > $maximumPriceMinor) {
            throw new \InvalidArgumentException('Minimum price cannot exceed maximum price.');
        }

        foreach ($characteristicValues as $id => $values) {
            if (!is_int($id) || $id < 1 || !is_array($values) || !array_is_list($values) || [] === $values) {
                throw new \InvalidArgumentException('Each characteristic filter must use a positive id and a list of values.');
            }

            foreach ($values as $value) {
                if (!is_string($value) || '' === trim($value)) {
                    throw new \InvalidArgumentException('Characteristic filter values cannot be empty.');
                }
            }
        }
    }

    private static function assertPrice(?int $amount, string $label): void
    {
        if (null !== $amount && $amount < 0) {
            throw new \InvalidArgumentException($label.' cannot be negative.');
        }
    }

    /** @param list<int> $ids */
    private static function assertPositiveIds(array $ids, string $label): void
    {
        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1) {
                throw new \InvalidArgumentException($label.' must be positive integers.');
            }
        }
    }
}
