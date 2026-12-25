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
        $data['offerYear'] = $this->page->getOfferYear();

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

        $assets->loadCss('Public/vendor/choices/choices.min.css');
        $assets->loadCss('Public/css/style.css');

        $assets->loadCss('Public/fonts/oswald/oswald.css');
        $assets->loadCss('Public/fonts/fontawesome/css/fontawesome.min.css');
        $assets->loadCss('Public/fonts/fontawesome/css/solid.min.css');

        $assets->loadCss('Public/vendor/toastify/toastify.css');

        $assets->loadJs('Public/js/main.js');
        $assets->loadJs('Public/vendor/choices/choices.min.js');

        $assets->loadJs('Public/js/messages.js');
        $assets->loadJs('Public/js/menu.js');
        $assets->loadJs('Public/js/cart.js');

        $assets->loadJs('Public/vendor/toastify/toastify.js');

        if (!empty($_SESSION['app']['sessionExpired'])) {
            $assets->addJsInline('window.sessionExpired = true;');
            unset($_SESSION['app']['sessionExpired']);
        }

        if (!empty($_SESSION['app']['googleLinked'])) {
            $assets->addJsInline('window.googleLinked = true;');
            unset($_SESSION['app']['googleLinked']);
        }
    }

    protected function shouldShowCart(): bool
    {
        return true;
    }

    protected function getMenuManager(): MenuInterface
    {
        return new MenuManager($this->langManager, $this->page->getOfferYear());
    }

    protected function getTranslations(): array
    {
        return $this->langManager->getTranslations();
    }
}