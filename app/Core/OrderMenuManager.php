<?php

namespace App\Core;

class OrderMenuManager implements MenuInterface {

    protected array $buttons = [];
    protected array $translations;

    protected array $flow = [];

    public function hasToggle(): bool
    {
        return false;
    }

    protected array $defaultFlow = [
        'zamowienie',
        'LoR',
        'DoP',
        'podsumowanie'
    ];

    protected bool $isLoggedIn = false;

    protected string $currentStep = 'zamowienie';

    public function __construct(LanguageManager $lang, string $currentStep = 'zamowienie') {
        $this->translations = $lang->getTranslations();
        $this->prepareFlow();
        $this->setStep($currentStep);
    }

    public function setLoggedIn(bool $isLoggedIn): void
    {
        $this->isLoggedIn = $isLoggedIn;

        $this->prepareFlow();
        $this->buildMenu();
    }


    protected function prepareFlow(): void
    {
        $this->flow = $this->defaultFlow;

        if ($this->isLoggedIn) {
            $this->flow = array_values(
                array_filter(
                    $this->flow,
                    fn($step) => $step !== 'LoR'
                )
            );
        }
    }

    public function setStep(string $step): void {
        if (in_array($step, $this->flow)) {
            $this->currentStep = $step;
        }
        $this->buildMenu();
    }

    protected function buildMenu(): void {

        $this->buttons = [];

        $currentIndex = array_search($this->currentStep, $this->flow);

        $labels = [
            'zamowienie' => $this->translations['menu_order']['cart'],
            'LoR' => $this->translations['menu_order']['login_register'],
            'DoP' => $this->translations['menu_order']['delivery_payment'],
            'podsumowanie' => $this->translations['menu_order']['summary'],
        ];

        foreach ($this->flow as $index => $step) {
            $this->buttons[] = [
                'label' => $labels[$step],
                'link' => $step,
                'disabled' => $index > $currentIndex,
                'active' => $step === $this->currentStep
            ];
        }
    }

    public function canAccess(string $step): bool {
        if (!in_array($step, $this->flow)) {
            return false;
        }

        $currentIndex = array_search($this->currentStep, $this->flow);
        $stepIndex = array_search($step, $this->flow);

        return $stepIndex <= $currentIndex;
    }

    public function getButtons(): array {
        return $this->buttons;
    }
}