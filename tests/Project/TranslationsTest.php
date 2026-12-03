<?php

namespace Tests\Project;

use PHPUnit\Framework\TestCase;
use Tests\Support\ProjectFiles;

class TranslationsTest extends TestCase
{
    private static function translations(string $lang): array
    {
        return ProjectFiles::flatten(include ProjectFiles::root() . "/lang/$lang.php");
    }

    public function testPolishAndEnglishHaveTheSameKeys(): void
    {
        $pl = self::translations('pl');
        $en = self::translations('en');

        $this->assertSame([], array_keys(array_diff_key($pl, $en)), 'Keys missing in lang/en.php');
        $this->assertSame([], array_keys(array_diff_key($en, $pl)), 'Keys missing in lang/pl.php');
    }

    public function testPolishAndEnglishKeysAreInTheSameOrder(): void
    {
        $this->assertSame(
            array_keys(self::translations('pl')),
            array_keys(self::translations('en'))
        );
    }

    public function testNoTranslationIsEmpty(): void
    {
        foreach (['pl', 'en'] as $lang) {
            foreach (self::translations($lang) as $key => $value) {
                $this->assertNotSame('', trim((string) $value), "Empty translation $lang: $key");
            }
        }
    }

    public function testEveryKeyUsedInCodeExists(): void
    {
        $used = [];

        foreach (ProjectFiles::sourceFiles(['php']) as $file) {
            $source = file_get_contents($file);

            preg_match_all("/\\\$translations\\[['\"]([^'\"]+)['\"]\\]\\[['\"]([^'\"]+)['\"]\\]/", $source, $direct, PREG_SET_ORDER);
            foreach ($direct as $match) {
                $used[$match[1] . '.' . $match[2]][] = basename($file);
            }

            preg_match_all("/(?:->t|setTitleKey|setDescriptionKey)\\(['\"]([a-zA-Z_]+\\.[^'\"]+)['\"]\\)/", $source, $keys, PREG_SET_ORDER);
            foreach ($keys as $match) {
                $used[$match[1]][] = basename($file);
            }
        }

        $this->assertNotEmpty($used);

        foreach (['pl', 'en'] as $lang) {
            $translations = self::translations($lang);
            $missing = [];

            foreach ($used as $key => $files) {
                if (!array_key_exists($key, $translations)) {
                    $missing[] = $key . ' (' . implode(', ', array_unique($files)) . ')';
                }
            }

            $this->assertSame([], $missing, "Keys used in code but missing in lang/$lang.php");
        }
    }

    public function testFaqExistsInBothLanguages(): void
    {
        $this->assertFileExists(ProjectFiles::root() . '/Views/Pages/Main/FaQ.pl.php');
        $this->assertFileExists(ProjectFiles::root() . '/Views/Pages/Main/FaQ.en.php');
    }
}