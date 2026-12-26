<?php

namespace Tests\Project;

use App\Validator\ClientValidator;
use PHPUnit\Framework\TestCase;
use Tests\Support\ProjectFiles;

class ValidationRulesTest extends TestCase
{
    public function testRulesForJavaScriptHaveNoDelimiters(): void
    {
        foreach (ClientValidator::jsRules() as $name => $pattern) {
            $this->assertStringStartsWith('^', $pattern, "Rule $name");
            $this->assertStringEndsWith('$', $pattern, "Rule $name");
        }
    }

    public function testRulesForJavaScriptMatchPhpConstants(): void
    {
        $rules = ClientValidator::jsRules();

        $this->assertSame(ClientValidator::PASSWORD_REGEX, '/' . $rules['password'] . '/u');
        $this->assertSame(ClientValidator::LOGIN_REGEX, '/' . $rules['login'] . '/u');
        $this->assertSame(ClientValidator::NAME_REGEX, '/' . $rules['name'] . '/u');
        $this->assertSame(ClientValidator::SURNAME_REGEX, '/' . $rules['surname'] . '/u');
        $this->assertSame(ClientValidator::PLACE_REGEX, '/' . $rules['place'] . '/u');
        $this->assertSame(ClientValidator::HOUSE_NUMBER_REGEX, '/' . $rules['houseNumber'] . '/u');
        $this->assertSame(ClientValidator::PHONE_REGEX, '/' . $rules['phoneNumber'] . '/');
    }

    public function testJavaScriptDoesNotKeepOwnCopiesOfRules(): void
    {
        $copies = [];

        foreach (ProjectFiles::sourceFiles(['js']) as $file) {
            $source = file_get_contents($file);

            if (str_contains($source, '\p{Lu}') || str_contains($source, '[0-9A-Za-z_-]{4,24}')) {
                $copies[] = basename($file);
            }
        }

        $this->assertSame([], $copies, 'Use validationRule() instead of copying the regex');
    }

    public function testRulesAreExposedInPageHeader(): void
    {
        $header = file_get_contents(ProjectFiles::root() . '/Views/Layout/Header.php');

        $this->assertStringContainsString('ClientValidator::jsRules()', $header);
        $this->assertStringContainsString('window.validationRule', $header);
    }
}