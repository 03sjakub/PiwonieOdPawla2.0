<?php

namespace App\Core;

abstract class BaseController
{
    protected Page $page;
    protected LanguageManager $langManager;
    protected CurrencyManager $currencyManager;

    public function __construct(Page $page, LanguageManager $langManager, CurrencyManager $currencyManager)
    {
        $this->page = $page;
        $this->langManager = $langManager;
        $this->currencyManager = $currencyManager;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function render(string $view, array $data = []): void
    {
        $currency = $_SESSION['user']['currency'] ?? 'PLN';

        $this->currencyManager->setCurrency($currency);
        $data['translations'] = $this->langManager->getTranslations();

        $this->loadGlobalAssets();

        $menuManager = $this->getMenuManager();
        $this->page->setMenuButtons($menuManager->getButtons());
        $this->page->setMenuToggle(
            $this->getMenuManager() instanceof OrderMenuManager
                ? false
                : true
        );
        $this->page->setShowCart($this->shouldShowCart());
        extract($data);

        ob_start();
        include __DIR__ . "/../../Views/$view";
        $content = ob_get_clean();

        $this->page->setContent($content);

        $this->page->show();
    }

    protected function loadGlobalAssets(): void
    {
        $assets = $this->page->assets();

        $assets->loadCss('https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css');
        $assets->loadCss('Public/css/style.css');

        $assets->loadCss('https://fonts.googleapis.com/css2?family=Oswald:wght@400;600&display=swap');
        $assets->loadCss('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css');

        $assets->loadCss('https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/14.7.0/nouislider.min.css');

        $assets->loadCss('https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css');

        $assets->loadJs('Public/js/main.js');
        $assets->loadJs('https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js');

        $assets->loadJs('Public/js/messages.js');
        $assets->loadJs('Public/js/menu.js');
        $assets->loadJs('Public/js/cart.js');

        $assets->loadJs('https://cdn.jsdelivr.net/npm/toastify-js');
    }

    protected function shouldShowCart(): bool
    {
        return true;
    }

    protected function getMenuManager(): MenuInterface
    {
        return new MenuManager($this->langManager);
    }

    protected function getTranslations(): array
    {
        return $this->langManager->getTranslations();
    }
}
