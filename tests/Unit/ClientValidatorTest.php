<?php

namespace Tests\Unit;

use App\Validator\ClientValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ClientValidatorTest extends TestCase
{
    private function validRegistration(): array
    {
        return [
            'name' => 'Jan',
            'surname' => 'Kowalski',
            'login' => 'jan_kowalski',
            'password' => 'Haslo1234',
            'confirmPassword' => 'Haslo1234',
            'email' => 'jan@example.com',
            'country' => 'PL',
            'city' => 'Lublin',
            'street' => 'Lipowa',
            'houseNumber' => '12A',
            'apartmentNumber' => '',
            'zipCode' => '20-001',
            'countryCode' => '+48',
            'phoneNumber' => '600700800',
        ];
    }

    public function testValidRegistrationPasses(): void
    {
        $validator = new ClientValidator('register');

        $this->assertTrue($validator->validate($this->validRegistration()));
        $this->assertSame([], $validator->getErrors());
    }

    public function testPolishCharactersAreAccepted(): void
    {
        $data = $this->validRegistration();
        $data['name'] = 'Łukasz';
        $data['surname'] = 'Żółkiewski-Śliwa';
        $data['city'] = 'Bielsko-Biała';
        $data['street'] = 'Świętego Józefa';

        $validator = new ClientValidator('register');

        $this->assertTrue($validator->validate($data), json_encode($validator->getErrors()));
    }

    public static function validStreets(): array
    {
        return [
            ['3 Maja'],
            ['Plac 1000-lecia'],
            ['ul. Polna'],
            ['Al. Jana Pawła II'],
            ['11 Listopada'],
            ["O'Connell Street"],
        ];
    }

    #[DataProvider('validStreets')]
    public function testStreetAcceptsDigitsDotsAndLowercase(string $street): void
    {
        $data = $this->validRegistration();
        $data['street'] = $street;

        $validator = new ClientValidator('register');

        $this->assertTrue($validator->validate($data), json_encode($validator->getErrors()));
    }

    public static function realCustomers(): array
    {
        return [
            ['surname', "O'Connor"], ['surname', 'O’Connor'], ['surname', 'McDonald'], ['surname', 'de Vries'],
            ['surname', 'von Müller'], ['surname', 'Kowalska - Wiśniewska'], ['surname', 'KOWALSKI'],
            ['name', 'Jean-Pierre'], ['name', 'Anna Maria'], ['city', 'Dublin 6'], ['city', "'s-Hertogenbosch"],
            ['city', 'Frankfurt (Oder)'], ['city', 'Bielsko-Biała'], ['street', 'os. Jana III Sobieskiego'],
            ['street', '3 Maja'], ['street', 'Rue de l’Église'], ['email', str_repeat('a', 45) . '@example.test'],
        ];
    }

    #[DataProvider('realCustomers')]
    public function testRealNamesAndPlacesAreAccepted(string $field, string $value): void
    {
        $data = $this->validRegistration();
        $data[$field] = $value;

        $validator = new ClientValidator('register');

        $this->assertTrue($validator->validate($data), json_encode($validator->getErrors()));
    }

    public static function invalidFields(): array
    {
        return [
            'name longer than 50 characters' => ['name', str_repeat('a', 51)],
            'name with digits' => ['name', 'Jan2'],
            'surname too short' => ['surname', 'K'],
            'login too short' => ['login', 'abc'],
            'login with space' => ['login', 'jan kowalski'],
            'password without uppercase' => ['password', 'haslo1234'],
            'password too short' => ['password', 'Haslo1'],
            'email invalid' => ['email', 'jan@'],
            'city with special chars' => ['city', 'Lublin!'],
            'street too short' => ['street', 'L'],
            'street with special chars' => ['street', 'Lipowa!'],
            'house number empty' => ['houseNumber', ''],
            'apartment number special chars' => ['apartmentNumber', '!!'],
            'house number longer than 8 characters' => ['houseNumber', '123456789'],
            'apartment number longer than 8 characters' => ['apartmentNumber', '123456789'],
            'zip code with markup' => ['zipCode', '<b>00-001'],
            'street as array' => ['street', ['Lipowa']],
            'apartment number as array' => ['apartmentNumber', ['x' => '5']],
            'email longer than 100 characters' => ['email', str_repeat('a', 60) . '@' . str_repeat('b', 40) . '.test'],
            'phone with letters' => ['phoneNumber', '600abc700'],
            'country code with letters' => ['countryCode', '+4a'],
            'country not a code' => ['country', 'Polska'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function testInvalidFieldIsReported(string $field, string|array $value): void
    {
        $data = $this->validRegistration();
        $data[$field] = $value;

        $validator = new ClientValidator('register');

        $this->assertFalse($validator->validate($data));
        $this->assertArrayHasKey($field, $validator->getErrors());
    }

    public function testMissingFieldIsReported(): void
    {
        $data = $this->validRegistration();
        unset($data['email']);

        $validator = new ClientValidator('register');

        $this->assertFalse($validator->validate($data));
        $this->assertArrayHasKey('email', $validator->getErrors());
    }

    public function testOptionalStreetAndApartmentCanBeEmpty(): void
    {
        $data = $this->validRegistration();
        $data['street'] = '';
        $data['apartmentNumber'] = '';

        $validator = new ClientValidator('register');

        $this->assertTrue($validator->validate($data));
    }

    public function testUpdateModeDoesNotRequireLoginOrPassword(): void
    {
        $data = $this->validRegistration();
        unset($data['login'], $data['password'], $data['confirmPassword']);

        $validator = new ClientValidator('update');

        $this->assertTrue($validator->validate($data));
    }

    public function testErrorsAreResetBetweenValidations(): void
    {
        $validator = new ClientValidator('register');

        $invalid = $this->validRegistration();
        $invalid['email'] = 'wrong';

        $this->assertFalse($validator->validate($invalid));
        $this->assertTrue($validator->validate($this->validRegistration()));
        $this->assertSame([], $validator->getErrors());
    }

    public static function passwords(): array
    {
        return [
            'valid' => ['Haslo1234', true],
            'only uppercase letter and 8 chars' => ['Abcdefgh', true],
            'polish characters with A-Z uppercase' => ['żółwik12A', true],
            'polish uppercase letter' => ['Żółwik123', true],
            'only lowercase polish letters' => ['żółwik123', false],
            'too short' => ['Hasl1', false],
            'no uppercase' => ['haslo1234', false],
            'empty' => ['', false],
            'one character' => ['1', false],
        ];
    }

    #[DataProvider('passwords')]
    public function testPasswordStrength(string $password, bool $expected): void
    {
        $this->assertSame($expected, ClientValidator::isStrongPassword($password));
    }

    public function testHouseNumberUpToEightCharacters(): void
    {
        $data = $this->validRegistration();
        $data['houseNumber'] = '12A/5';
        $data['apartmentNumber'] = '12345678';

        $validator = new ClientValidator('register');

        $this->assertTrue($validator->validate($data), json_encode($validator->getErrors()));
    }
}