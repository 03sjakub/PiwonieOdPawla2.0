<?php

namespace App\Core;

use App\Helpers\Seo;
use App\Managers\SeasonManager;

class Page
{
    protected string $title = "Piwonie od Pawła";
    protected ?string $description = null;
    protected string $content = "";
    protected ?array $menuButtons = null;
    protected bool $showMenuToggle = true;
    protected bool $showCart = true;
    protected bool $showSplash = false;
    protected ?array $structuredData = null;
    protected ?string $canonicalUrl = null;
    protected ShoppingCart $cart;
    protected AssetManager $assetManager;
    protected LanguageManager $languageManager;
    protected CurrencyManager $currencyManager;

    public function __construct(ShoppingCart $cart, AssetManager $assetManager, LanguageManager $languageManager, CurrencyManager $currencyManager, private SeasonManager $seasonManager)
    {
        $this->cart = $cart;
        $this->assetManager = $assetManager;
        $this->languageManager = $languageManager;
        $this->currencyManager = $currencyManager;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function setTitleKey(string $key): void
    {
        $this->title = $this->languageManager->t($key);
    }

    public function setDescription(string $description): void
    {
        $text = html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        if (mb_strlen($text) > 160) {
            $text = rtrim(mb_substr($text, 0, 157)) . '...';
        }

        $this->description = $text;
    }

    public function setDescriptionKey(string $key): void
    {
        $this->setDescription($this->languageManager->t($key));
    }

    public function setContent(string $content): void
    {
        $this->content = $content;
    }

    public function setMenuButtons(array $buttons): void
    {
        $this->menuButtons = $buttons;
    }

    public function setMenuToggle(bool $show): void
    {
        $this->showMenuToggle = $show;
    }

    public function getMenuToggle(): bool
    {
        return $this->showMenuToggle;
    }

    public function setShowCart(bool $show): void
    {
        $this->showCart = $show;
    }

    public function setShowSplash(bool $show): void
    {
        $this->showSplash = $show;
    }

    public function setStructuredData(array $data): void
    {
        $this->structuredData = $data;
    }

    public function setCanonicalPath(string $path): void
    {
        $this->canonicalUrl = Seo::absoluteUrl($path);
    }

    public function getOfferYear(): int
    {
        return $this->seasonManager->getOfferYear();
    }

    public function assets(): AssetManager
    {
        return $this->assetManager;
    }

    public function show(): void
    {
        $this->showHeader();
        $this->showContent();
        $this->showFooter();
    }

    protected function showHeader(): void
    {
        $title = $this->title;
        $description = $this->description ?? $this->languageManager->t('meta.default');
        $css = $this->assetManager->renderCss();
        $structuredData = $this->structuredData;
        $canonicalUrl = $this->canonicalUrl;

        include __DIR__ . "/../../Views/Layout/Header.php";
    }

    protected function showContent(): void
    {
        $lang = $this->languageManager->getLanguage();
        $currency = $this->currencyManager->getCurrency();
        $translations = $this->languageManager->getTranslations();
        $menuButtons = $this->menuButtons;
        $showMenuToggle = $this->showMenuToggle;
        $cartHtml = $this->showCart ? $this->cart->render() : '';
        $content = $this->content;
        $showSplash = $this->showSplash;

        include __DIR__ . "/../../Views/Layout/Content.php";
    }

    protected function showFooter(): void
    {
        $js = $this->assetManager->renderJs();
        $jsInline = $this->assetManager->renderInlineJs();
        $jsData = $this->assetManager->renderJsData();
        $translations = $this->languageManager->getTranslations();

        include __DIR__ . "/../../Views/Layout/Footer.php";
    }
}