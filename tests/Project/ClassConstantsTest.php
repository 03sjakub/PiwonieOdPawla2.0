<?php

namespace Tests\Project;

use PHPUnit\Framework\TestCase;

class ClassConstantsTest extends TestCase
{
    public function testEverySelfConstantIsDefinedInItsClass(): void
    {
        $missing = [];
        $root = dirname(__DIR__, 2) . '/app';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $code = file_get_contents($file->getPathname());
            preg_match_all('/self::([A-Z][A-Z0-9_]+)\b/', $code, $used);
            preg_match_all('/const\s+([A-Z][A-Z0-9_]+)\s*=/', $code, $defined);

            foreach (array_diff(array_unique($used[1]), $defined[1]) as $name) {
                $missing[] = substr($file->getPathname(), strlen($root) + 1) . ': self::' . $name;
            }
        }

        $this->assertSame([], $missing);
    }
}