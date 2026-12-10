<?php

declare(strict_types=1);

namespace App\Favorite\Domain\Entity;

use App\Favorite\Domain\Exception\ProductNotInFavoritesException;
use App\Favorite\Domain\ValueObject\FavoriteOwner;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'favorite')]
#[ORM\UniqueConstraint(name: 'uniq_favorite_user', columns: ['user_id'])]
#[ORM\UniqueConstraint(name: 'uniq_favorite_guest_token', columns: ['guest_token'])]
class Favorite
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(name: 'id', type: 'bigint', unique: true)]
    private ?int $id = null;

    #[ORM\Column(name: 'user_id', type: 'bigint', nullable: true)]
    private ?int $userId;

    #[ORM\Column(name: 'guest_token', type: 'string', length: 64, nullable: true)]
    private ?string $guestToken;

    /**
     * Saved products in insertion order: the oldest item is first, the most recently added is last.
     *
     * @var Collection<int, FavoriteItem>
     */
    #[ORM\OneToMany(mappedBy: 'favorite', targetEntity: FavoriteItem::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $items;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $updatedAt;

    private function __construct(FavoriteOwner $owner, \DateTimeImmutable $now)
    {
        $this->userId = $owner->getUserId();
        $this->guestToken = $owner->getGuestToken();
        $this->items = new ArrayCollection();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public static function create(FavoriteOwner $owner, \DateTimeImmutable $now): self
    {
        return new self($owner, $now);
    }

    /** Remembers a product. A second add of the same product leaves the list unchanged. */
    public function addProduct(int $productId, \DateTimeImmutable $now): void
    {
        if (null !== $this->findItem($productId)) {
            return;
        }

        $this->items->add(new FavoriteItem($this, $productId));
        $this->updatedAt = $now;
    }

    public function removeProduct(int $productId, \DateTimeImmutable $now): void
    {
        $item = $this->findItem($productId) ?? throw ProductNotInFavoritesException::withProductId($productId);

        $this->items->removeElement($item);
        $this->updatedAt = $now;
    }

    public function containsProduct(int $productId): bool
    {
        return null !== $this->findItem($productId);
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    /** Number of saved products, not a quantity of units. */
    public function count(): int
    {
        return $this->items->count();
    }

    /** @return list<int> */
    public function getProductIds(): array
    {
        return array_values(array_map(
            static fn (FavoriteItem $item): int => $item->getProductId(),
            $this->items->toArray(),
        ));
    }

    /** @return list<FavoriteItem> */
    public function getItems(): array
    {
        return array_values($this->items->toArray());
    }

    public function getOwner(): FavoriteOwner
    {
        return null !== $this->guestToken
            ? FavoriteOwner::guest($this->guestToken)
            : FavoriteOwner::user($this->userId ?? throw new \LogicException('Favorite list has no owner.'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function findItem(int $productId): ?FavoriteItem
    {
        foreach ($this->items as $item) {
            if ($item->getProductId() === $productId) {
                return $item;
            }
        }

        return null;
    }
}
