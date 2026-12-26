<?php

namespace App\Managers;

use App\Core\LanguageManager;
use App\Repositories\HomeContentRepository;
use App\Services\FileService;

class HomeContentManager
{
    public const MAX_SLIDES = 10;
    public const SLIDE_MAX_SIZE = 2400;
    public const SECTION_MAX_SIZE = 1600;
    public const LANGUAGES = ['pl', 'en'];
    public const FIELDS = ['title' => 100, 'subtitle' => 100, 'description' => 1000];

    private const SLIDE_DIR = 'Public/img/slider';
    private const SECTION_DIR = 'Public/img/home';

    private const DEFAULT_SLIDES = [
        'Public/img/slider/slide1.jpg',
        'Public/img/slider/slide2.jpg',
        'Public/img/slider/slide3.jpg',
        'Public/img/slider/slide4.jpg',
    ];

    private const DEFAULT_IMAGES = [
        'roots' => 'Public/img/home/roots.jpg',
        'flowers' => 'Public/img/home/cut_flowers.jpg',
        'plant' => 'Public/img/home/plant-passport.png',
    ];

    public function __construct(
        private HomeContentRepository $homeContentRepository,
        private FileService $fileService,
        private LanguageManager $languageManager
    ) {}

    public function getSlides(): array
    {
        return $this->slidesFrom($this->loadContent());
    }

    public function getSections(string $lang): array
    {
        $sections = $this->getEditableSections();

        return array_map(
            fn(array $section) => ['image' => $section['image']] + ($section['texts'][$lang] ?? $section['texts']['pl']),
            $sections
        );
    }

    public function getEditableSections(): array
    {
        $content = $this->loadContent();
        $sections = [];

        foreach (self::DEFAULT_IMAGES as $key => $defaultImage) {
            $saved = $content[$key] ?? [];
            $image = $saved['image'] ?? null;
            $sections[$key] = [
                'image' => $this->isUsableImage($image) ? $image : $defaultImage,
                'texts' => [],
            ];

            foreach (self::LANGUAGES as $lang) {
                $defaults = $this->languageManager->getTranslationsForLanguage($lang)[$key];

                foreach (array_keys(self::FIELDS) as $field) {
                    $text = $saved['texts'][$lang][$field] ?? '';
                    $sections[$key]['texts'][$lang][$field] = $text !== '' ? $text : $defaults[$field];
                }
            }
        }

        return $sections;
    }

    public function saveSlides(array $order, array $removed, array $files): void
    {
        $current = $this->slidesFrom($this->homeContentRepository->getAll());

        $slides = array_values(array_unique(array_merge(
            array_values(array_filter($order, fn($slide) => in_array($slide, $current, true))),
            $current
        )));
        $slides = array_values(array_filter($slides, fn(string $slide) => !in_array($slide, $removed, true)));

        $files = $this->sentFiles($files);

        if (count($slides) + count($files) > self::MAX_SLIDES) {
            throw new \DomainException('Slider może mieć najwyżej ' . self::MAX_SLIDES . ' zdjęć.');
        }

        if (!$slides && !$files) {
            throw new \DomainException('W sliderze musi zostać co najmniej jedno zdjęcie.');
        }

        $added = [];

        try {
            foreach ($files as $file) {
                $added[] = $this->fileService->storePageImage($file, self::SLIDE_DIR, self::SLIDE_MAX_SIZE);
            }

            $this->homeContentRepository->save('slides', array_merge($slides, $added));
        } catch (\Throwable $e) {
            array_map($this->deleteUploaded(...), $added);
            throw $e;
        }

        array_map($this->deleteUploaded(...), array_diff($current, $slides));
    }

    public function saveSection(string $key, array $texts, array $file): void
    {
        if (!isset(self::DEFAULT_IMAGES[$key])) {
            throw new \DomainException('Nie ma takiej sekcji.');
        }

        $saved = $this->homeContentRepository->getAll()[$key] ?? [];
        $oldImage = $saved['image'] ?? null;
        $content = ['image' => $oldImage, 'texts' => []];

        foreach (self::LANGUAGES as $lang) {
            $defaults = $this->languageManager->getTranslationsForLanguage($lang)[$key];

            foreach (self::FIELDS as $field => $maxLength) {
                $text = $texts[$lang][$field] ?? '';
                $text = is_string($text) ? trim(str_replace("\r\n", "\n", $text)) : '';

                if (mb_strlen($text) > $maxLength) {
                    throw new \DomainException('Tekst może mieć najwyżej ' . $maxLength . ' znaków.');
                }

                if ($text !== '' && $text !== $defaults[$field]) {
                    $content['texts'][$lang][$field] = $text;
                }
            }
        }

        $files = $this->sentFiles($file);
        $newImage = null;

        try {
            if ($files) {
                $newImage = $this->fileService->storePageImage($files[0], self::SECTION_DIR, self::SECTION_MAX_SIZE);
                $content['image'] = $newImage;
            }

            $this->homeContentRepository->save($key, $content);
        } catch (\Throwable $e) {
            $this->deleteUploaded($newImage);
            throw $e;
        }

        if ($newImage !== null) {
            $this->deleteUploaded($oldImage);
        }
    }

    private function loadContent(): array
    {
        try {
            return $this->homeContentRepository->getAll();
        } catch (\Throwable $e) {
            error_log('Home content: ' . $e->getMessage());
            return [];
        }
    }

    private function slidesFrom(array $content): array
    {
        $slides = array_values(array_filter($content['slides'] ?? [], $this->isUsableImage(...)));

        return $slides ?: self::DEFAULT_SLIDES;
    }

    private function isUsableImage(mixed $path): bool
    {
        return is_string($path)
            && preg_match('~\APublic/img/(slider|home)/[A-Za-z0-9_-]+\.(jpg|png|webp)\z~', $path) === 1
            && is_file($path);
    }

    private function deleteUploaded(?string $path): void
    {
        if ($path !== null) {
            $this->fileService->deletePageImage($path);
        }
    }

    private function sentFiles(array $files): array
    {
        $sent = [];

        foreach ((array) ($files['error'] ?? []) as $i => $error) {
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($error !== UPLOAD_ERR_OK) {
                throw new \DomainException('Nie udało się wysłać zdjęcia. Plik może być za duży.');
            }

            $sent[] = ['tmp_name' => ((array) $files['tmp_name'])[$i], 'name' => ((array) $files['name'])[$i]];
        }

        return $sent;
    }
}