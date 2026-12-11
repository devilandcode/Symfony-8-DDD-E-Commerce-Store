<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\Infrastructure\Http\Request\CatalogPageQueryParameters;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class CatalogPageQueryParametersTest extends TestCase
{
    public function testItMapsValidatedParametersToApplicationFilters(): void
    {
        $query = new CatalogPageQueryParameters();
        $query->page = 2;
        $query->categories = ['2', '2', '4'];
        $query->brands = ['7'];
        $query->characteristics = [11 => [' Eau de parfum ', '']];
        $query->priceMin = 9000;
        $query->priceMax = 1500;

        self::assertCount(0, self::validator()->validate($query));
        self::assertSame(2, $query->toPageNumber()->value);
        $filters = $query->toFilters();
        self::assertSame([2, 4], $filters->categoryIds);
        self::assertSame([7], $filters->brandIds);
        self::assertSame([11 => ['Eau de parfum']], $filters->characteristicValues);
        self::assertSame(1500, $filters->minimumPriceMinor);
        self::assertSame(9000, $filters->maximumPriceMinor);
    }

    public function testItRejectsANegativePrice(): void
    {
        $query = new CatalogPageQueryParameters();
        $query->priceMin = -1;

        self::assertGreaterThan(0, self::validator()->validate($query)->count());
    }

    public function testItRejectsInvalidPageAndFilterValues(): void
    {
        $query = new CatalogPageQueryParameters();
        $query->page = 0;
        $query->brands = ['invalid', '9999999999999999999999999'];
        $query->characteristics = ['invalid-id' => ['value']];

        $violations = self::validator()->validate($query);

        self::assertGreaterThanOrEqual(3, $violations->count());
    }

    private static function validator(): \Symfony\Component\Validator\Validator\ValidatorInterface
    {
        return Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }
}
