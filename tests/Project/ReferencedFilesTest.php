<?php

namespace Tests\Project;

use PHPUnit\Framework\TestCase;
use Tests\Support\ProjectFiles;

class ReferencedFilesTest extends TestCase
{
    public function testEveryReferencedViewExists(): void
    {
        $missing = [];
        $found = 0;

        foreach (ProjectFiles::sourceFiles(['php']) as $file) {
            preg_match_all('#[\'"](Pages/[A-Za-z]+/[A-Za-z.]+\.php)[\'"]#', file_get_contents($file), $matches);

            foreach ($matches[1] as $view) {
                $found++;

                if (!file_exists(ProjectFiles::root() . '/Views/' . $view)) {
                    $missing[] = $view . ' (' . basename($file) . ')';
                }
            }
        }

        $this->assertGreaterThan(0, $found);
        $this->assertSame([], array_values(array_unique($missing)));
    }

    public function testEveryReferencedAssetExists(): void
    {
        $missing = [];
        $found = 0;

        foreach (ProjectFiles::sourceFiles(['php', 'js']) as $file) {
            preg_match_all(
                '#(Public/(?:css|js|img)/[A-Za-z0-9_./-]+\.(?:css|js|png|jpe?g|svg|webp|ico))#',
                file_get_contents($file),
                $matches
            );

            foreach ($matches[1] as $asset) {
                $found++;

                if (!file_exists(ProjectFiles::root() . '/' . $asset)) {
                    $missing[] = $asset . ' (' . basename($file) . ')';
                }
            }
        }

        $this->assertGreaterThan(0, $found);
        $this->assertSame([], array_values(array_unique($missing)));
    }

    public function testMaintenancePageExists(): void
    {
        $this->assertFileExists(ProjectFiles::root() . '/Public/maintenance.php');
    }

    public function testPhpFilesHaveValidSyntax(): void
    {
        if (!function_exists('exec')) {
            $this->markTestSkipped('exec() is not available');
        }

        $errors = [];

        foreach (ProjectFiles::sourceFiles(['php']) as $file) {
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);

            if ($code !== 0) {
                $errors[] = $file;
            }
        }

        $this->assertSame([], $errors);
    }
}