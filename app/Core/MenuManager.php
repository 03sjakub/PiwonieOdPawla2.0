<?php

namespace App\Core;

class MenuManager implements MenuInterface {
    protected $buttons = [];
    protected $translations;

    public function __construct(LanguageManager $lang, private int $offerYear) {
        $this->translations = $lang->getTranslations();
        $this->buildMenu();
    }

    public function hasToggle(): bool
    {
        return true;
    }

    protected function buildMenu(): void {

        if ($_SESSION['user']['zalogowany'] ?? false) {

            $status = $_SESSION['user']['userStatus'] ?? 0;

            if ($status >= 2) {
                $submenu = [
                    [
                        'label' => $this->translations['menu']['users'],
                        'link' => "uzytkownicy"
                    ],
                    [
                        'label' => $this->translations['menu']['orders_owner'],
                        'link' => "orders"
                    ],
                    [
                        'label' => $this->translations['menu']['digging'],
                        'link' => "digging"
                    ],
                    [
                        'label' => $this->translations['menu']['adminPanel'],
                        'link' => "panel"
                    ]
                ];
            } else {
                $submenu = [
                    [
                        'label' => $this->translations['menu']['orders'],
                        'link' => "historiaZamowien"
                    ],
                ];
            }

            $this->buttons = [
                [
                    'label' => $this->translations['menu']['home'],
                    'link' => "glowna",
                ],
                [
                    'label' => $this->translations['menu']['offer'] . ' ' . $this->offerYear,
                    'link' => "zamow",
                ],
                [
                    'label' => $this->translations['menu']['contact'],
                    'link' => "kontakt",
                ],
                [
                    'label' => $this->translations['menu']['account'],
                    'link' => "konto",
                    'submenu' => $submenu
                ],
                [
                    'label' => $this->translations['menu']['logout'],
                    'link' => "wyloguj",
                    'post' => true,
                ]
            ];

        } else {

            $this->buttons = [
                [
                    'label' => $this->translations['menu']['home'],
                    'link' => "glowna",
                ],
                [
                    'label' => $this->translations['menu']['offer'] . ' ' . $this->offerYear,
                    'link' => "zamow",
                ],
                [
                    'label' => $this->translations['menu']['contact'],
                    'link' => "kontakt",
                ],
                [
                    'label' => $this->translations['menu']['login'],
                    'link' => "logowanie",
                    'submenu' => [
                        [
                            'label' => $this->translations['menu']['register'],
                            'link' => "rejestracja"
                        ]
                    ]
                ]
            ];
        }
    }

    public function getButtons(): array {
        return $this->buttons;
    }
}