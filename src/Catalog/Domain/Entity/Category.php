<?php

declare(strict_types=1);

namespace App\Catalog\Domain\Entity;

use App\Shared\Domain\ValueObject\Slug;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'category')]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(name: 'id', type: 'bigint', unique: true)]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255, nullable: false)]
    private string $title;

    #[ORM\Embedded(class: Slug::class, columnPrefix: false)]
    private Slug $slug;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $h1 = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(name: 'parent_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL', foreignKeyName: 'fk_category_parent')]
    private ?self $parent = null;

    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent')]
    #[ORM\OrderBy(['pos' => \SortDirection::Ascending])]
    private Collection $children;

    /** @var Collection<int, CategoryCharacteristic> */
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: CategoryCharacteristic::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $characteristics;

    /** @var Collection<int, Product> */
    #[ORM\OneToMany(targetEntity: Product::class, mappedBy: 'category')]
    #[ORM\OrderBy(['pos' => \SortDirection::Ascending])]
    private Collection $products;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $level = 0;

    #[ORM\Column(name: 'description', type: 'text', nullable: true)]
    private ?string $desc = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $content = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $seo_title = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $seo_description = null;

    #[ORM\Column(type: 'integer', nullable: false, options: ['default' => 0])]
    private int $pos = 0;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => true])]
    private bool $is_active = true;

    #[ORM\Column(type: 'datetime', nullable: false)]
    private \DateTime $created_at;

    #[ORM\Column(type: 'datetime', nullable: false)]
    private \DateTime $updated_at;

    private function __construct()
    {
        $this->children = new ArrayCollection();
        $this->characteristics = new ArrayCollection();
        $this->products = new ArrayCollection();
    }

    public static function create(
        string $title,
        Slug $slug,
        ?string $h1,
        ?self $parent,
        int $level,
        ?string $description,
        ?string $content,
        ?string $seoTitle,
        ?string $seoDescription,
        int $position,
        bool $isActive,
        \DateTime $now,
    ): self {
        $category = new self();
        $category->update(
            $title,
            $slug,
            $h1,
            $parent,
            $level,
            $description,
            $content,
            $seoTitle,
            $seoDescription,
            $position,
            $isActive,
            $now,
        );
        $category->created_at = $now;

        return $category;
    }

    public function update(
        string $title,
        Slug $slug,
        ?string $h1,
        ?self $parent,
        int $level,
        ?string $description,
        ?string $content,
        ?string $seoTitle,
        ?string $seoDescription,
        int $position,
        bool $isActive,
        \DateTime $updatedAt,
    ): void {
        $title = trim($title);
        if ('' === $title) {
            throw new \InvalidArgumentException('Category title cannot be empty.');
        }

        $this->title = $title;
        $this->slug = $slug;
        $this->h1 = $h1;
        $this->parent = $parent;
        $this->level = $level;
        $this->desc = $description;
        $this->content = $content;
        $this->seo_title = $seoTitle;
        $this->seo_description = $seoDescription;
        $this->pos = $position;
        $this->is_active = $isActive;
        $this->updated_at = $updatedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): Slug
    {
        return $this->slug;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getH1(): ?string
    {
        return $this->h1;
    }
    
    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function getProducts(): Collection
    {
        return $this->products;
    }

    public function assignCharacteristic(
        Characteristic $characteristic,
        bool $isActive,
        bool $inFilter,
        \DateTime $updatedAt,
    ): void {
        foreach ($this->characteristics as $assignment) {
            if ($assignment->getCharacteristic() === $characteristic
                || (null !== $assignment->getCharacteristic()->getId()
                    && $assignment->getCharacteristic()->getId() === $characteristic->getId())) {
                $assignment->update($isActive, $inFilter, $updatedAt);

                return;
            }
        }

        $this->characteristics->add(CategoryCharacteristic::create(
            $this,
            $characteristic,
            $isActive,
            $inFilter,
            $updatedAt,
        ));
    }

    public function removeCharacteristic(Characteristic $characteristic): void
    {
        foreach ($this->characteristics as $assignment) {
            if ($assignment->getCharacteristic() === $characteristic
                || (null !== $assignment->getCharacteristic()->getId()
                    && $assignment->getCharacteristic()->getId() === $characteristic->getId())) {
                $this->characteristics->removeElement($assignment);

                return;
            }
        }
    }

    /** @return list<CategoryCharacteristic> */
    public function getCharacteristicAssignments(): array
    {
        return array_values($this->characteristics->toArray());
    }

    public function getDesc(): ?string
    {
        return $this->desc;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function getPos(): int
    {
        return $this->pos;
    }

    public function getSeoTitle(): ?string
    {
        return $this->seo_title;
    }

    public function getSeoDescription(): ?string
    {
        return $this->seo_description;
    }

    public function getIsActive(): bool
    {
        return $this->is_active;
    }

    /** A category is visible on the storefront only while it and every ancestor are active. */
    public function isVisible(): bool
    {
        return $this->is_active && (null === $this->parent || $this->parent->isVisible());
    }

    public function getCreatedAt(): \DateTime
    {
        return $this->created_at;
    }

    public function getUpdatedAt(): \DateTime
    {
        return $this->updated_at;
    }
}
