<?php

use App\Managers\FurgonetkaManager;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiException;
use VeryCodeCom\FurgonetkaApi\Exception\FurgonetkaApiTwoFactorRequiredException;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/configure.php';

$ask = static function (string $label): string {
    echo $label;

    return trim((string) fgets(STDIN));
};

$client = FurgonetkaManager::createClient();
$username = $ask('Login (e-mail) konta Furgonetki: ');
$password = $ask('Hasło: ');

try {
    try {
        $client->connectWithPassword($username, $password);
    } catch (FurgonetkaApiTwoFactorRequiredException $e) {
        $client->connectWithTwoFactor($e->hint(), $username, $ask('Kod weryfikacji dwuetapowej: '));
    }
} catch (FurgonetkaApiException $e) {
    fwrite(STDERR, 'Logowanie nieudane: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo 'Zalogowano. Token zapisany w ' . FurgonetkaManager::tokenFile() . PHP_EOL;