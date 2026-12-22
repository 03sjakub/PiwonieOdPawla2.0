<?php

namespace App\Managers;

use App\Core\LanguageManager;
use App\Entities\Order;
use App\Entities\OrderingCustomer;

class MailPreviewManager
{
    public const TEMPLATES = [
        'autoOrder' => ['label' => 'Potwierdzenie zamówienia', 'template' => 'AutoOrderMail', 'subject' => ['autoMail', 'heading']],
        'paymentStatus' => ['label' => 'Płatność otrzymana', 'template' => 'PaymentStatusMail', 'subject' => ['paymentStatusMail', 'heading']],
        'orderPacked' => ['label' => 'Zamówienie spakowane', 'template' => 'OrderPackedMail', 'subject' => ['orderPackedMail', 'title']],
        'orderShipped' => ['label' => 'Zamówienie wysłane', 'template' => 'OrderShippedMail', 'subject' => ['orderShippedMail', 'title']],
        'orderDelivered' => ['label' => 'Zamówienie dostarczone', 'template' => 'OrderDeliveredMail', 'subject' => ['orderDeliveredMail', 'title']],
        'account' => ['label' => 'Założenie konta', 'template' => 'AccountMail', 'subject' => ['accountMail', 'heading']],
        'accountGoogle' => ['label' => 'Założenie konta przez Google', 'template' => 'AccountMail', 'subject' => ['accountMail', 'heading']],
        'resetPassword' => ['label' => 'Reset hasła', 'template' => 'ResetPasswordMail', 'subject' => ['resetPasswordMail', 'title']],
        'googlePassword' => ['label' => 'Reset hasła na koncie Google', 'template' => 'GooglePasswordMail', 'subject' => ['googlePasswordMail', 'title']],
        'loginUnlock' => ['label' => 'Odblokowanie logowania', 'template' => 'LoginUnlockMail', 'subject' => ['loginUnlockMail', 'title']],
        'emailChangeConfirm' => ['label' => 'Zmiana emaila: potwierdzenie na nowy adres', 'template' => 'EmailChangeConfirmMail', 'subject' => ['emailChangeMail', 'confirm_title']],
        'emailChangeRequested' => ['label' => 'Zmiana emaila: ostrzeżenie na stary adres', 'template' => 'EmailChangeRequestedMail', 'subject' => ['emailChangeMail', 'request_title']],
        'emailChanged' => ['label' => 'Zmiana emaila: adres zmieniony', 'template' => 'EmailChangedNoticeMail', 'subject' => ['emailChangeMail', 'notice_title']],
        'shippingLabels' => ['label' => 'Etykiety przesyłek (do właściciela)', 'template' => 'ShippingLabelsMail', 'subject' => 'Etykiety przesyłek InPost (2)', 'onlyPolish' => true],
    ];

    public function __construct(
        private MailManager $mailManager,
        private MailDataManager $mailDataManager,
        private LanguageManager $languageManager
    ) {}

    public function getLabels(): array
    {
        return array_map(fn(array $mail) => $mail['label'], self::TEMPLATES);
    }

    public function preview(string $key, string $lang): ?array
    {
        $mail = self::TEMPLATES[$key] ?? null;

        if ($mail === null) {
            return null;
        }

        $lang = $lang === 'en' && empty($mail['onlyPolish']) ? 'en' : 'pl';
        $translations = $this->languageManager->getTranslationsForLanguage($lang);

        $html = $this->mailManager->render(
            $mail['template'],
            $this->sampleData($key, $lang) + ['translations' => $translations]
        );

        $subject = $mail['subject'];

        return [
            'subject' => is_array($subject) ? $translations[$subject[0]][$subject[1]] : $subject,
            'lang' => $lang,
            'html' => str_replace('cid:logo_cid', asset('Public/img/piw-paw.png'), $html)
                . '<style>a { pointer-events: none; }</style>',
        ];
    }

    private function sampleData(string $key, string $lang): array
    {
        $appUrl = rtrim((string) env('APP_URL', ''), '/');

        return match ($key) {
            'autoOrder', 'paymentStatus', 'orderPacked', 'orderShipped', 'orderDelivered' => $this->sampleOrder($key, $lang),
            'account' => ['login' => 'anna.nowak'],
            'accountGoogle' => ['login' => 'anna.nowak', 'googleRegister' => true],
            'resetPassword' => ['resetLink' => $appUrl . '/resetPassword?token=PRZYKLAD'],
            'googlePassword' => ['name' => 'Anna'],
            'loginUnlock' => ['unlockLink' => $appUrl . '/odblokujLogowanie?token=PRZYKLAD'],
            'emailChangeConfirm' => ['newEmail' => 'nowy.adres@example.com', 'link' => $appUrl . '/potwierdzEmail?token=PRZYKLAD'],
            'emailChangeRequested' => ['newEmail' => 'nowy.adres@example.com', 'cancelLink' => $appUrl . '/anulujEmail?token=PRZYKLAD'],
            'emailChanged' => ['newEmail' => 'nowy.adres@example.com'],
            'shippingLabels' => [
                'labelOrders' => [
                    ['number' => '123/27', 'receiver' => 'Anna Nowak', 'point' => 'KRA010', 'size' => 'B', 'tracking' => '600000000000000000000001', 'label' => true],
                    ['number' => '124/27', 'receiver' => 'Jan Kowalski', 'point' => 'WAW100', 'size' => 'C', 'tracking' => '', 'label' => false],
                ],
                'failedOrders' => ['125/27' => 'Przykładowy komunikat błędu z Furgonetki'],
            ],
        };
    }

    private function sampleOrder(string $key, string $lang): array
    {
        $polish = $lang === 'pl';

        $order = new Order([
            'orderId' => 123,
            'orderYear' => OrderManager::seasonYear(),
            'totalPrice' => $polish ? 240.0 : 60.0,
            'deliveryCost' => $polish ? 22.0 : 15.0,
            'fullPrice' => $polish ? 262.0 : 75.0,
            'discount' => $polish ? 20.0 : 5.0,
            'deposit' => 0.0,
            'endPrice' => $polish ? 242.0 : 70.0,
            'currency' => $polish ? 'PLN' : 'EUR',
            'orderDate' => date('Y-m-d H:i:s'),
            'paymentMethod' => 'bank_transfer',
            'paymentStatus' => $key === 'autoOrder' ? 'unpaid' : 'paid',
            'deliveryMethod' => $polish ? 'inpost' : 'dpd',
            'parcelPointCode' => $polish ? 'KRA010' : null,
            'parcelPointName' => $polish ? 'Paczkomat KRA010' : null,
        ]);

        $customer = new OrderingCustomer([
            'name' => 'Anna',
            'surname' => 'Nowak',
            'email' => 'anna.nowak@example.com',
            'country' => $polish ? 'PL' : 'DE',
            'city' => $polish ? 'Kraków' : 'Berlin',
            'street' => $polish ? 'Lipowa' : 'Lindenstraße',
            'houseNumber' => '5',
            'apartmentNumber' => '2',
            'zipCode' => $polish ? '30-001' : '10969',
            'countryCode' => $polish ? '+48' : '+49',
            'phoneNumber' => '600700800',
        ]);

        return $this->mailDataManager->buildComplexVariables($order, $customer);
    }
}