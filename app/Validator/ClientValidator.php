<?php

namespace App\Validator;

class ClientValidator
{
    public const NAME_REGEX = "/^\p{Lu}[\p{Ll}'-]{1,24}( \p{Lu}[\p{Ll}'-]{1,24})?$/u";
    public const SURNAME_REGEX = "/^\p{Lu}[\p{Ll}'-]{1,24}([- ]\p{Lu}[\p{Ll}'-]{1,24})?$/u";
    public const PLACE_REGEX = "/^\p{Lu}[\p{L}.'-]{1,24}( [\p{L}][\p{L}.'-]{1,24})*$/u";
    public const STREET_REGEX = "/^(?=.{2,100}$)[\p{L}\d][\p{L}\d.'-]*( [\p{L}\d][\p{L}\d.'-]*)*$/u";
    public const HOUSE_NUMBER_REGEX = '/^[\p{L}\d][\p{L}\d .\/,#-]{0,7}$/u';
    public const LOGIN_REGEX = '/^[0-9A-Za-z_-]{4,24}$/u';
    public const PASSWORD_REGEX = '/^(?=.*\p{Lu}).{8,}$/u';
    public const EMAIL_MAX_LENGTH = 40;
    public const ZIP_CODE_REGEX = '/^[\p{L}\d][\p{L}\d -]{1,8}$/u';
    public const PHONE_REGEX = '/^[\d\s-]{4,15}$/';
    public const COUNTRY_CODE_REGEX = '/^\+?\d{1,4}$/';
    public const COUNTRY_REGEX = '/^[A-Z]{2,3}$/';

    protected array $errors = [];
    protected array $rules = [];
    public function __construct(string $mode = 'register')
    {
        $customRules = [
            'name' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::NAME_REGEX
                ]
            ],

            'surname' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::SURNAME_REGEX
                ]
            ],

            'email' => FILTER_VALIDATE_EMAIL,

            'city' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::PLACE_REGEX
                ]
            ],

            'street' => [
                'filter' => FILTER_CALLBACK,
                'options' => function ($value) {
                    $value = trim($value);

                    if ($value === '') {
                        return '';
                    }

                    return preg_match(
                        self::STREET_REGEX,
                        $value
                    ) ? $value : false;
                }
            ],

            'houseNumber' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::HOUSE_NUMBER_REGEX
                ]
            ],

            'apartmentNumber' => [
                'filter' => FILTER_CALLBACK,
                'options' => function ($value) {
                    $value = trim($value);

                    if ($value === '') {
                        return '';
                    }

                    return preg_match(
                        self::HOUSE_NUMBER_REGEX,
                        $value
                    ) ? $value : false;
                }
            ],

            'zipCode' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::ZIP_CODE_REGEX
                ]
            ],

            'phoneNumber' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::PHONE_REGEX
                ]
            ],

            'countryCode' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::COUNTRY_CODE_REGEX
                ]
            ],

            'country' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => [
                    'regexp' => self::COUNTRY_REGEX
                ]
            ]
        ];
        if ($mode === 'register') {
            $this->rules = $customRules + [
                    'login' => [
                        'filter' => FILTER_VALIDATE_REGEXP,
                        'options' => [
                            'regexp' => self::LOGIN_REGEX
                        ]
                    ],

                    'password' => [
                        'filter' => FILTER_VALIDATE_REGEXP,
                        'options' => [
                            'regexp' => self::PASSWORD_REGEX
                        ]
                    ],

                    'confirmPassword' => FILTER_DEFAULT,
                ];
        }

        if($mode === 'update') {
            $this->rules = $customRules;
        }

        if($mode === 'password') {
            $this->rules =[
                'password' => FILTER_DEFAULT,
                'newPassword' => FILTER_DEFAULT,
                'confirmPassword' => FILTER_DEFAULT
            ];
        }
    }

    public function validate(array $data): bool {
        $this->errors = [];

        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $data) && !is_string($data[$field]) && !is_int($data[$field])) {
                $this->errors[$field] = true;
            }
        }

        if (isset($data['email']) && is_string($data['email']) && mb_strlen($data['email']) > self::EMAIL_MAX_LENGTH) {
            $this->errors['email'] = true;
        }

        if ($this->errors) {
            return false;
        }

        $filtered = filter_var_array($data, $this->rules);

        foreach ($filtered as $field => $value) {
            if ($value === false || $value === null) {
                $this->errors[$field] = true;
            }
        }

        return empty($this->errors);
    }

    public static function jsRules(): array {
        $rules = [
            'name' => self::NAME_REGEX,
            'surname' => self::SURNAME_REGEX,
            'place' => self::PLACE_REGEX,
            'street' => self::STREET_REGEX,
            'houseNumber' => self::HOUSE_NUMBER_REGEX,
            'login' => self::LOGIN_REGEX,
            'password' => self::PASSWORD_REGEX,
            'phoneNumber' => self::PHONE_REGEX,
        ];

        return array_map(
            fn (string $regex) => preg_replace('~^/(.*)/[a-z]*$~s', '$1', $regex),
            $rules
        );
    }

    public static function isStrongPassword(string $password): bool {
        return preg_match(self::PASSWORD_REGEX, $password) === 1;
    }

    public function getErrors(): array {
        return $this->errors;
    }
}