<?php

namespace Tests\Unit;

use App\Core\LanguageManager;
use App\Managers\HomeContentManager;
use App\Repositories\HomeContentRepository;
use App\Services\FileService;
use App\Services\ImageService;
use PHPUnit\Framework\TestCase;

class HomeContentManagerTest extends TestCase
{
    private const SLIDES = [
        'Public/img/slider/slide1.jpg',
        'Public/img/slider/slide2.jpg',
        'Public/img/slider/slide3.jpg',
        'Public/img/slider/slide4.jpg',
    ];

    private object $repository;
    private object $files;
    private string $previousDirectory;

    protected function setUp(): void
    {
        $this->previousDirectory = getcwd();
        chdir(dirname(__DIR__, 2));

        $this->repository = new class extends HomeContentRepository {
            public array $content = [];
            public bool $broken = false;

            public function __construct() {}

            public function getAll(): array
            {
                if ($this->broken) {
                    throw new \RuntimeException('no table');
                }

                return $this->content;
            }

            public function save(string $name, array $content): void
            {
                if ($this->broken) {
                    throw new \RuntimeException('no table');
                }

                $this->content[$name] = $content;
            }
        };

        $this->files = new class(new ImageService()) extends FileService {
            public array $deleted = [];

            public function storePageImage(array $file, string $dir, int $maxSize): string
            {
                return $dir . '/' . $file['name'];
            }

            public function deletePageImage(string $path): void
            {
                $this->deleted[] = $path;
            }
        };
    }

    protected function tearDown(): void
    {
        chdir($this->previousDirectory);
    }

    private function manager(): HomeContentManager
    {
        return new HomeContentManager($this->repository, $this->files, new LanguageManager());
    }

    private function upload(string ...$names): array
    {
        return [
            'name' => $names,
            'tmp_name' => $names,
            'error' => array_fill(0, count($names), UPLOAD_ERR_OK),
        ];
    }

    private function errorOf(callable $action): string
    {
        try {
            $action();
        } catch (\DomainException $e) {
            return $e->getMessage();
        }

        return '';
    }

    public function testDefaultsAreUsedWhenTableIsMissing(): void
    {
        $this->repository->broken = true;

        $this->assertSame(self::SLIDES, $this->manager()->getSlides());
        $this->assertSame('Sadzonki piwonii', $this->manager()->getSections('pl')['roots']['title']);
        $this->assertSame('Peony roots', $this->manager()->getSections('en')['roots']['title']);
    }

    public function testSlidesAreReorderedRemovedAndAdded(): void
    {
        $this->manager()->saveSlides(
            [self::SLIDES[2], self::SLIDES[0], 'Public/img/slider/../../../configure.php', self::SLIDES[1]],
            [self::SLIDES[0]],
            $this->upload('new.jpg')
        );

        $this->assertSame(
            [self::SLIDES[2], self::SLIDES[1], self::SLIDES[3], 'Public/img/slider/new.jpg'],
            $this->repository->content['slides']
        );
        $this->assertSame([self::SLIDES[0]], array_values($this->files->deleted));
    }

    public function testSliderCannotBeEmptyOrTooLong(): void
    {
        $this->assertNotSame('', $this->errorOf(fn() => $this->manager()->saveSlides([], self::SLIDES, [])));
        $this->assertNotSame('', $this->errorOf(fn() => $this->manager()->saveSlides(
            self::SLIDES,
            [],
            $this->upload(...array_map(fn(int $i) => "$i.jpg", range(1, HomeContentManager::MAX_SLIDES - 3)))
        )));
        $this->assertSame([], $this->repository->content);
    }

    public function testUploadedFilesAreDeletedWhenSavingFails(): void
    {
        $this->repository = new class extends HomeContentRepository {
            public function __construct() {}
            public function getAll(): array { return []; }
            public function save(string $name, array $content): void { throw new \RuntimeException('down'); }
        };

        try {
            $this->manager()->saveSlides(self::SLIDES, [], $this->upload('new.jpg'));
        } catch (\RuntimeException $e) {
        }

        $this->assertSame(['Public/img/slider/new.jpg'], $this->files->deleted);
    }

    public function testSectionStoresOnlyChangedTexts(): void
    {
        $this->manager()->saveSection('roots', [
            'pl' => ['title' => 'Sadzonki piwonii', 'subtitle' => 'Nowy podtytuł', 'description' => ''],
            'en' => ['title' => ['array']],
        ], []);

        $this->assertSame(['pl' => ['subtitle' => 'Nowy podtytuł']], $this->repository->content['roots']['texts']);

        $section = $this->manager()->getSections('pl')['roots'];
        $this->assertSame('Nowy podtytuł', $section['subtitle']);
        $this->assertSame('Sadzonki piwonii', $section['title']);
        $this->assertSame('Public/img/home/roots.jpg', $section['image']);
    }

    public function testUnknownSectionAndTooLongTextAreRejected(): void
    {
        $this->assertNotSame('', $this->errorOf(fn() => $this->manager()->saveSection('footer', [], [])));
        $this->assertNotSame('', $this->errorOf(fn() => $this->manager()->saveSection('roots', ['pl' => ['title' => str_repeat('ą', 101)]], [])));
    }
}