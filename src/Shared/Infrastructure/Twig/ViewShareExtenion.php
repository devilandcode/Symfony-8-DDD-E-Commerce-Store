<?php

namespace App\Shared\Infrastructure\Twig;



use App\Cart\Application\FrontUseCases\GetCartSummary\GetCartSummaryHandler;
use App\Cart\Application\FrontUseCases\Output\CartSummaryDTO;
use App\Favorite\Application\FrontUseCases\GetFavoriteSummary\GetFavoriteSummaryHandler;
use App\Favorite\Application\FrontUseCases\Output\FavoriteSummaryDTO;
use App\Catalog\Application\Category\FrontUseCases\ListCategory\ListActiveRootCategoryHandler;
use App\Content\Application\SiteMenu\FrontUseCases\ListActiveRootMenus\ListActiveRootMenusHandler;
use App\Content\Domain\Entity\SiteMenu;
use App\Shared\Infrastructure\Image\ImageVariantProcessor;
use App\Setting\Application\FrontUseCases\ListContactSettings\ListContactSettingsHandler;
use App\Setting\Application\FrontUseCases\ListContentSetting\ListContentSettingHandler;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ViewShareExtenion extends AbstractExtension
{
    /** @var list<SiteMenu>|null */
    private ?array $siteMenus = null;

    private ?array $settings = null;

    /** @var list<Category>|null */
    private ?array $menuCategories = null;

    private ?CartSummaryDTO $cartSummary = null;

    private ?FavoriteSummaryDTO $favoriteSummary = null;

    public function __construct(
        private ListActiveRootMenusHandler $listActiveRootMenus,
        private ListContactSettingsHandler $listContactSettings,
        private ListContentSettingHandler $listContentSetting,
        private ListActiveRootCategoryHandler $listActiveRootCategories,
        private readonly ImageVariantProcessor $imageVariantProcessor,
        private readonly GetCartSummaryHandler $getCartSummary,
        private readonly GetFavoriteSummaryHandler $getFavoriteSummary,
    ){}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('site_menus', function() {
                if (null === $this->siteMenus) {
                    $this->siteMenus = ($this->listActiveRootMenus)();
                }

                return $this->siteMenus;
            }),

            new TwigFunction('settings', function() {
                if (null === $this->settings) {
                    $this->settings = [
                        'contacts' => ['payload' => ($this->listContactSettings)()->toArray()],
                        'content' => ['payload' => ($this->listContentSetting)()->toArray()],
                    ];
                }

                return $this->settings;
            }),

            new TwigFunction('menu_categories', function() {
                if (null === $this->menuCategories) {
                    $this->menuCategories = ($this->listActiveRootCategories)();
                }
            
                return $this->menuCategories;
            }),

            new TwigFunction('cart_summary', fn (): CartSummaryDTO => $this->cartSummary ??= ($this->getCartSummary)()),

            new TwigFunction('favorite_summary', fn (): FavoriteSummaryDTO => $this->favoriteSummary ??= ($this->getFavoriteSummary)()),

            new TwigFunction('image_variant', $this->createVariant(...)),
        ];
    }

    public function createVariant(?string $sourcePath, int $width, int $height, string $fit = 'contain'): ?string
    {
        return $this->imageVariantProcessor->create($sourcePath, $width, $height, $fit);
    }
}
