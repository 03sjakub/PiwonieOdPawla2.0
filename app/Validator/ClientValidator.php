<?php

namespace App\Validator;

class ClientValidator
{
    public const PASSWORD_REGEX = '/^(?=.*\p{Lu}).{8,}$/u';
    protected array $errors = [];
    protected array $rules = [];
    public function __construct(string $mode = 'register')
    {
		$customRules = [
		    'name' => [
		        'filter' => FILTER_VALIDATE_REGEXP,
		        'options' => [
		            'regexp' => "/^\p{Lu}[\p{Ll}'-]{1,24}( \p{Lu}[\p{Ll}'-]{1,24})?$/u"
		        ]
		    ],
		
		    'surname' => [
		        'filter' => FILTER_VALIDATE_REGEXP,
		        'options' => [
		            'regexp' => "/^\p{Lu}[\p{Ll}'-]{1,24}([- ]\p{Lu}[\p{Ll}'-]{1,24})?$/u"
		        ]
		    ],
		
		    'email' => FILTER_VALIDATE_EMAIL,
		
		    'city' => [
		        'filter' => FILTER_VALIDATE_REGEXP,
		        'options' => [
		            'regexp' => " /^\p{Lu}[\p{L}.'-]{1,24}( [\p{L}][\p{L}.'-]{1,24})*$/u"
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
                        "/^\p{Lu}[\p{L}.'-]{1,24}( [\p{L}][\p{L}.'-]{1,24})*$/u",
                        $value
                    ) ? $value : false;
                }
            ],
		
		    'houseNumber' => [
		        'filter' => FILTER_VALIDATE_REGEXP,
		        'options' => [
		            'regexp' => '/^[\p{L}\d][\p{L}\d .\/,#-]{0,29}$/u'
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
		                '/^[\p{L}\d][\p{L}\d .\/,#-]{0,29}$/u',
		                $value
		            ) ? $value : false;
		        }
		    ],
		
		    'zipCode' => FILTER_DEFAULT,
		
		    'phoneNumber' => FILTER_DEFAULT,
		
		    'countryCode' => FILTER_DEFAULT,
		
		    'country' => FILTER_DEFAULT
		];
        if ($mode === 'register') {
            $this->rules = $customRules + [
                    'login' => [
                        'filter' => FILTER_VALIDATE_REGEXP,
                        'options' => [
                            'regexp' => '/^[0-9A-Za-z_-]{4,24}$/'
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
        $filtered = filter_var_array($data, $this->rules);

        foreach ($filtered as $field => $value) {
            if ($value === false || $value === null) {
                $this->errors[$field] = true;
            }
        }

        return empty($this->errors);
    }

    public static function isStrongPassword(string $password): bool {
        return preg_match(self::PASSWORD_REGEX, $password) === 1;
    }

    public function getErrors(): array {
        return $this->errors;
    }
}