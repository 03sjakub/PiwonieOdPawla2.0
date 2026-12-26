<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\OrderPricing;
use App\Core\ShoppingCartManager;
use App\Helpers\Csrf;
use App\Helpers\Price;
use App\Managers\CountryManager;
use App\Managers\HomeContentManager;
use App\Managers\MailDataManager;
use App\Managers\MailManager;
use App\Managers\OrderManager;
use App\Managers\PdfManager;
use App\Managers\StorageManager;
use App\Helpers\RateLimiter;
use App\Helpers\Seo;

class MainController extends BaseController
{
    public const ORDER_MAX_PER_HOUR=5;
    public const ORDER_MAX_PER_IP=50;
    private OrderManager $orderManager;
    private PdfManager $pdfManager;
    private MailManager $mailManager;
    private StorageManager $storageManager;
    private MailDataManager $mailDataManager;
    private CountryManager $countryManager;
    private ShoppingCartManager $shoppingCartManager;
    private OrderPricing $orderPricing;
    private RateLimiter $rateLimiter;
    private HomeContentManager $homeContentManager;

    public function __construct(
        \App\Core\Page $page,
        \App\Core\LanguageManager $langManager,
        \App\Core\CurrencyManager $currencyManager,
        StorageManager $storageManager,
        OrderManager $orderManager,
        PdfManager $pdfManager,
        MailManager $mailManager,
        MailDataManager $mailDataManager,
        CountryManager $countryManager,
        ShoppingCartManager $shoppingCartManager,
        OrderPricing $orderPricing,
        RateLimiter $rateLimiter,
        HomeContentManager $homeContentManager
    ) {
        parent::__construct($page, $langManager, $currencyManager);

        $this->shoppingCartManager = $shoppingCartManager;
        $this->orderPricing = $orderPricing;

        $this->storageManager = $storageManager;
        $this->orderManager = $orderManager;
        $this->pdfManager = $pdfManager;
        $this->mailManager = $mailManager;
        $this->mailDataManager = $mailDataManager;
        $this->countryManager = $countryManager;
        $this->rateLimiter = $rateLimiter;
        $this->homeContentManager = $homeContentManager;
    }

    public function handle(string $action, array $params): void
    {
        if (str_starts_with($action, 'produkt/')) {

            $slug = $params['slug'] ?? null;

            $this->showProductPage($slug);
        }

        switch ($action) {
            case 'glowna':
                $this->showHomePage();
                break;
            case 'zamow':
                $this->showOrderPage();
                break;
            case 'info':
                $this->showInfo();
                break;
            case 'kontakt':
                $this->showContact();
                break;
            case 'regulamin':
                $this->showTerms();
                break;
            case 'FaQ':
                $this->showFaQ();
                break;
            case 'notFound':
                $this->showNotFound();
                break;
            case 'sitemap.xml':
                $this->showSitemap();
                break;
        }
    }

    private function showHomePage(): void {
        $this->page->assets()->loadCss('Public/css/home.css');
        $this->page->assets()->loadCss('Public/css/slide.css');

        $this->page->assets()->loadJs('Public/js/slide.js');
        $this->page->assets()->loadJs('Public/js/home.js');

        if (empty($_COOKIE['splashShown'])) {
            setcookie('splashShown', '1', [
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $this->page->assets()->loadCss('Public/css/splash.css');
            $this->page->assets()->loadJs('Public/js/splash.js');
            $this->page->setShowSplash(true);
        }

        $this->page->setTitleKey('home.title');
        $this->page->setDescriptionKey('meta.home');
        $this->page->setCanonicalPath('');

        $slides = $this->homeContentManager->getSlides();
        $sections = $this->homeContentManager->getSections($this->langManager->getLanguage());

        $this->render("Pages/Main/home.php", compact('slides', 'sections'));
    }

    private function showOrderPage(): void {
        $this->page->assets()->loadCss('Public/vendor/nouislider/nouislider.min.css');
        $this->page->assets()->loadCss('Public/css/offer.css');
        $this->page->assets()->loadCss('Public/css/search.css');
        $this->page->assets()->loadJs('Public/js/offer.js');
        $this->page->assets()->loadJs('Public/js/addProduct.js');
        $this->page->assets()->loadJs('Public/js/editProduct.js');
        $this->page->assets()->loadJs('Public/vendor/nouislider/nouislider.min.js');
        $this->page->assets()->loadJs('Public/js/visibility.js');
        $this->page->assets()->loadJS('Public/js/editOrder.js');

        if(isset($_SESSION['app']['createAccount'])) {
            $this->page->assets()->addJsInline('window.createAccountT = true;');
            unset($_SESSION['app']['createAccount']);
        }

        if(isset($_SESSION['app']['productDeleted'])) {
            $this->page->assets()->addJsInline('window.productDeleted = true;');
            unset($_SESSION['app']['productDeleted']);
        }

        if(isset($_SESSION['app']['error'])) {
            $errorMessage = json_encode(
                (string) ($_SESSION['app']['errorMessage'] ?? ''),
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            );

            $this->page->assets()->addJsInline("
                window.deleteError = true;
                 window.errorMessage = {$errorMessage};
            ");

            unset($_SESSION['app']['error']);
            unset($_SESSION['app']['errorMessage']);
        }

        $filters = [
            'name' => $_POST['name'] ?? null,
            'color' => $_POST['color'] ?? null,
            'min_cena' => $_POST['min_cena'] ?? null,
            'max_cena' => $_POST['max_cena'] ?? null,
            'availability' => $_POST['availability'] ?? null
        ];

        $products = $this->storageManager->getProductWithFilters(
            $filters,
            $_SESSION['user']['userStatus'] ?? '0',
            $_SESSION['user']['currency'] ?? 'PLN'
        );

        $this->page->setTitleKey('offer.title');
        $this->page->setDescriptionKey('meta.offer');
        $this->page->setCanonicalPath('zamow');

        $this->render('Pages/Main/offer.php', compact('products', 'filters'));
    }

    private function showNotFound(): void
    {
        http_response_code(404);

        $this->page->assets()->loadCss('Public/css/notFound.css');
        $this->page->setTitleKey('notFound.title');

        $this->render('Pages/Main/notFound.php');
    }

    private function showSitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo Seo::sitemap($this->storageManager->getProductWithFilters([], 0, 'PLN'));
        exit;
    }

    private function showProductPage(string $slug): void {
        $data = $this->storageManager->getProduct($slug, (int) ($_SESSION['user']['userStatus'] ?? 0));

        if (!$data) {
            $this->showNotFound();
            return;
        }

        $this->page->assets()->loadCss('Public/css/product.css');
        $this->page->assets()->loadJs('Public/js/product.js');

        $lang = $this->langManager->getLanguage();

        $product = $data['product'];
        $images = $data['images'];
        $neighbours = ['prev' => $data['previous'], 'next' => $data['next']];

        $mainImage = null;

        foreach ($images as $img) {
            if ($img->isMain()) {
                $mainImage = $img;
                break;
            }
        }

        if (!$mainImage && !empty($images)) {
            $mainImage = $images[0];
        }

        $this->page->setTitle($product->getPeonyName() . $this->langManager->t('product.title_suffix'));
        $this->page->setCanonicalPath(Seo::productPath($product));

        $productDescription = $product->getDescription($lang);
        if (trim(strip_tags($productDescription)) !== '') {
            $this->page->setDescription($product->getPeonyName() . ' – ' . $productDescription);
        }

        $this->page->setStructuredData(Seo::productData(
            $product,
            $images,
            $lang,
            $_SESSION['user']['currency'] ?? 'PLN'
        ));

        $this->render('Pages/Main/product.php', compact('product', 'images', 'mainImage', 'lang', 'neighbours'));
    }

    private function showInfo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->placeOrder();
        }

        $orderNumber = $_SESSION['orderConfirmation'] ?? null;
        unset($_SESSION['orderConfirmation']);

        if (!$orderNumber) {
            redirect('glowna');
        }

        $this->page->assets()->loadCss('Public/css/info.css');
        $this->page->assets()->loadJs('Public/js/info.js');

        $this->page->setTitleKey('info.title');

        $this->render('Pages/Main/info.php', compact('orderNumber'));
    }

    private function placeOrder(): void
    {
        if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
            redirect('podsumowanie');
        }

        if (($_POST['acceptTerms'] ?? '') !== '1') {
            redirect('podsumowanie');
        }

        if (!isset($_SESSION['app']['dostawa']) || empty($_SESSION['app']['koszyk']['items'])) {
            if (!empty($_SESSION['orderConfirmation'])) {
                redirect('info');
            }

            redirect('glowna');
        }

        $validation = $this->shoppingCartManager->validateCart(
            $_SESSION['app']['koszyk'],
            $this->getTranslations()
        );

        $_SESSION['app']['koszyk'] = $validation['cart'];

        if (!empty($validation['messages']) || empty($validation['cart']['items'])) {
            $_SESSION['app']['cartMessages'] = $validation['messages'];
            redirect('zamowienie');
        }

        $pricing = $this->orderPricing->calculate($_SESSION);
        $this->orderPricing->storeInSession($pricing);

        if (($_POST['shownTotal'] ?? '') !== Price::shown($pricing['fullPrice'], $pricing['currency'])) {
            $_SESSION['app']['totalChanged'] = true;
            redirect('podsumowanie');
        }

        $isAdmin = ($_SESSION['user']['userStatus'] ?? 0) >= 2;
        $orderKey = 'order-ip:' . RateLimiter::clientIp();

        $recipient = mb_strtolower(trim((string) ($_SESSION['app']['dostawa']['email'] ?? '')));
        $recipientKey = 'order-email:' . hash('sha256', $recipient);

        if (!$isAdmin && !$this->rateLimiter->reserve($orderKey, self::ORDER_MAX_PER_IP, 3600)) {
            $_SESSION['app']['orderLimit'] = true;
            redirect('podsumowanie');
        }

        if (!$isAdmin && !$this->rateLimiter->reserve($recipientKey, self::ORDER_MAX_PER_HOUR, 3600)) {
            $this->rateLimiter->release($orderKey);
            $_SESSION['app']['orderLimit'] = true;
            redirect('podsumowanie');
        }

        $result = $this->orderManager->createOrder($_SESSION);

        if (!$result['success']) {
            if (!$isAdmin) {
                $this->rateLimiter->release($orderKey);
                $this->rateLimiter->release($recipientKey);
            }

            $_SESSION['app']['orderFailed'] = true;
            redirect('podsumowanie');
        }

        $app = $_SESSION['app'];
        unset($_SESSION['app']);

        $orderNumber = $result['orderNumber'];

        $pdfPath = null;

        try {
            $pdfPath = $this->pdfManager->generate($result['orderId'], true);
        } catch (\Throwable $e) {
            error_log('Order ' . $orderNumber . ': PDF generation failed: ' . $e->getMessage());
        }

        try {
            $order = $this->orderManager->getOrder($result['orderId']);
            $orderingCustomer = $this->orderManager->getOrderingCustomer($result['orderId']);

            if (!$order || !$orderingCustomer) {
                throw new \RuntimeException('Order ' . $orderNumber . ' not found after creation');
            }

            $documentLanguage =
                $this->countryManager->getDocumentLanguage($orderingCustomer->getCountry());

            $translations =
                $this->langManager->getTranslationsForLanguage($documentLanguage);

            $mailData = $this->mailDataManager->buildComplexVariables($order, $orderingCustomer);
            $mailData['translations'] = $translations;

            $this->mailManager->send(
                'AutoOrderMail',
                $mailData,
                $app['dostawa']['email'],
                $translations['autoMail']['heading'],
                $pdfPath
            );
        } catch (\Throwable $e) {
            error_log('Order ' . $orderNumber . ': confirmation mail failed: ' . $e->getMessage());

            if ($pdfPath && file_exists($pdfPath)) {
                unlink($pdfPath);
            }
        }

        $_SESSION['orderConfirmation'] = $orderNumber;

        redirect('info');
    }

    private function showContact(): void {
        $this->page->assets()->loadCss('Public/css/contact.css');
        $this->page->assets()->loadJs('Public/js/fbscript.js');

        $this->page->setTitleKey('contact.title');
        $this->page->setDescriptionKey('meta.contact');
        $this->page->setCanonicalPath('kontakt');

        $this->render('Pages/Main/contact.php');
    }

    private function showTerms(): void {
        $this->page->assets()->loadCss('Public/css/terms.css');
        $this->page->assets()->loadJs('Public/js/terms.js');

        $this->page->setTitleKey('terms.title');
        $this->page->setDescriptionKey('meta.terms');
        $this->page->setCanonicalPath('regulamin');

        $this->render('Pages/Main/terms.php');
    }

    private function showFaQ(): void {
        $this->page->assets()->loadCss('Public/css/terms.css');
        $this->page->assets()->loadJs('Public/js/terms.js');

        $lang = $this->langManager->getLanguage();

        $view = $lang === 'pl'
            ? 'Pages/Main/FaQ.pl.php'
            : 'Pages/Main/FaQ.en.php';

        $this->page->setTitle('FaQ');
        $this->page->setDescriptionKey('meta.faq');
        $this->page->setCanonicalPath('FaQ');

        $this->render($view);
    }
}