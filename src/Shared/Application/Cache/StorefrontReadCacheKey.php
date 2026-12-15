<?php

declare(strict_types=1);

namespace App\Shared\Application\Cache;

/**
 * Invalidated by (after a successful commit):
 * - SiteMenus:      CreateMenuHandler, UpdateMenuHandler, DeleteMenuHandler
 * - Settings:       SettingsManager::update() for the contacts and content sections
 * - MenuCategories: CreateCategoryHandler, UpdateCategoryHandler, DeleteCategoryHandler
 */
enum StorefrontReadCacheKey: string
{
    /**
     * Bump when the shape of a cached view item changes (StorefrontMenuItem,
     * StorefrontCategoryItem, the settings array), so entries written by the
     * previous deploy are ignored instead of being rendered.
     */
    private const string VERSION = 'v1';

    case SiteMenus = 'site_menus';
    case Settings = 'settings';
    case MenuCategories = 'menu_categories';

    public function storageKey(): string
    {
        return self::VERSION.'.'.$this->value;
    }
}
