<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Storefront;

use App\Catalog\Application\Category\FrontUseCases\ListCategory\ListActiveRootCategoryHandler;
use App\Catalog\Domain\Entity\Category;
use App\Content\Application\SiteMenu\FrontUseCases\ListActiveRootMenus\ListActiveRootMenusHandler;
use App\Content\Domain\Entity\SiteMenu;
use App\Setting\Application\FrontUseCases\ListContactSettings\ListContactSettingsHandler;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use App\Shared\Application\Cache\StorefrontReadCacheInterface;
use App\Shared\Application\Cache\StorefrontReadCacheKey;

final readonly class CachedStorefrontGlobals
{
    public function __construct(
        private StorefrontReadCacheInterface $storefrontReadCache,
        private ListActiveRootMenusHandler $listActiveRootMenus,
        private ListContactSettingsHandler $listContactSettings,
        private ListContentSettingHandler $listContentSetting,
        private ListActiveRootCategoryHandler $listActiveRootCategories,
    ) {
    }

    /**
     * @return list<StorefrontMenuItem>
     */
    public function siteMenus(): array
    {
        return $this->storefrontReadCache->get(StorefrontReadCacheKey::SiteMenus, $this->loadSiteMenus(...));
    }

    /**
     * @return array{contacts: array{payload: array<string, mixed>}, content: array{payload: array<string, mixed>}}
     */
    public function settings(): array
    {
        return $this->storefrontReadCache->get(StorefrontReadCacheKey::Settings, $this->loadSettings(...));
    }

    /**
     * @return list<StorefrontCategoryItem>
     */
    public function menuCategories(): array
    {
        return $this->storefrontReadCache->get(StorefrontReadCacheKey::MenuCategories, $this->loadMenuCategories(...));
    }

    /**
     * @return list<StorefrontMenuItem>
     */
    private function loadSiteMenus(): array
    {
        $items = [];
        foreach (($this->listActiveRootMenus)() as $menu) {
            $items[] = $this->menuItem($menu);
        }

        return $items;
    }

    private function menuItem(SiteMenu $menu): StorefrontMenuItem
    {
        $children = [];
        foreach ($menu->getChildren() as $child) {
            if (!$child instanceof SiteMenu) {
                throw new \LogicException('A site menu child must be a site menu.');
            }

            $children[] = new StorefrontMenuItem($child->getTitle(), $child->hasSlug(), $child->getSlug(), []);
        }

        return new StorefrontMenuItem($menu->getTitle(), $menu->hasSlug(), $menu->getSlug(), $children);
    }

    /**
     * @return array{contacts: array{payload: array<string, mixed>}, content: array{payload: array<string, mixed>}}
     */
    private function loadSettings(): array
    {
        return [
            'contacts' => ['payload' => ($this->listContactSettings)()->toArray()],
            'content' => ['payload' => ($this->listContentSetting)()->toArray()],
        ];
    }

    /**
     * @return list<StorefrontCategoryItem>
     */
    private function loadMenuCategories(): array
    {
        $items = [];
        foreach (($this->listActiveRootCategories)() as $category) {
            $items[] = $this->categoryItem($category);
        }

        return $items;
    }

    private function categoryItem(Category $category): StorefrontCategoryItem
    {
        $children = [];
        foreach ($category->getChildren() as $child) {
            if (!$child instanceof Category) {
                throw new \LogicException('A category child must be a category.');
            }

            $children[] = new StorefrontCategoryItem($child->getTitle(), $child->getSlug(), []);
        }

        return new StorefrontCategoryItem($category->getTitle(), $category->getSlug(), $children);
    }
}
