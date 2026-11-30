<?php

declare(strict_types=1);

namespace App\Tests\Catalog\Domain;

use App\Catalog\Domain\Entity\Brand;
use App\Catalog\Domain\Entity\Category;
use App\Catalog\Domain\Entity\Product;
use App\Catalog\Domain\ValueObject\Balance;
use App\Catalog\Domain\ValueObject\Price;
use App\Shared\Domain\ValueObject\Slug;
use PHPUnit\Framework\TestCase;

final class StorefrontVisibilityTest extends TestCase
{
    public function testACategoryIsVisibleOnlyWhileItAndItsAncestorsAreActive(): void
    {
        $root = $this->category('root', null, true);
        $child = $this->category('child', $root, true);

        self::assertTrue($root->isVisible());
        self::assertTrue($child->isVisible());

        self::assertFalse($this->category('inactive', null, false)->isVisible());
        self::assertFalse($this->category('orphan', $this->category('hidden-root', null, false), true)->isVisible());
    }

    public function testAProductIsVisibleOnlyWhileActiveInAVisibleCategory(): void
    {
        $visibleCategory = $this->category('visible', null, true);

        self::assertTrue($this->product($visibleCategory, true)->isVisible());
        self::assertFalse($this->product($visibleCategory, false)->isVisible());
        self::assertFalse($this->product($this->category('inactive', null, false), true)->isVisible());
        self::assertFalse($this->product($this->category('child', $this->category('hidden-root', null, false), true), true)->isVisible());
    }

    private function category(string $slug, ?Category $parent, bool $isActive): Category
    {
        return Category::create(ucfirst($slug), new Slug($slug), null, $parent, null === $parent ? 0 : 1, null, null, null, null, 0, $isActive, new \DateTime());
    }

    private function product(Category $category, bool $isActive): Product
    {
        $now = new \DateTime();

        return Product::create(
            'Perfume',
            new Slug('perfume'),
            null,
            null,
            new Price(1000, 'USD'),
            null,
            new Balance(1),
            $category,
            Brand::create('Brand', new Slug('brand'), null, null, null, null, 0, true, $now),
            null,
            null,
            null,
            null,
            0,
            false,
            false,
            $isActive,
            $now,
        );
    }
}
