<?php

declare(strict_types=1);

namespace App\Favorite\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'favorite_item')]
#[ORM\UniqueConstraint(name: 'uniq_favorite_item_favorite_product', columns: ['favorite_id', 'product_id'])]
#[ORM\Index(name: 'idx_favorite_item_product', columns: ['product_id'])]
class FavoriteItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(name: 'id', type: 'bigint', unique: true)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Favorite::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'favorite_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE', foreignKeyName: 'fk_favorite_item_favorite')]
    private Favorite $favorite;

    #[ORM\Column(name: 'product_id', type: 'bigint', nullable: false)]
    private int $productId;

    /** @internal Create items through Favorite::addProduct() only. */
    public function __construct(Favorite $favorite, int $productId)
    {
        if ($productId <= 0) {
            throw new \InvalidArgumentException('Favorite product id must be positive.');
        }

        $this->favorite = $favorite;
        $this->productId = $productId;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return (int) $this->productId;
    }
}
