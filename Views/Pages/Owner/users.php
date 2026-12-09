<?php
$payload = "<div class='users-container'>";

if ($users) {
    foreach ($users as $user) {
        $e = fn ($key) => htmlspecialchars((string) ($user[$key] ?? ''), ENT_QUOTES, 'UTF-8');
        $userId = (int) $user['id'];

        $payload .= "<div class='user-card' data-href='" . htmlspecialchars(url_with_params('historiaZamowienOwner', ['userId' => $userId])) . "'>
                <p><strong>{$e('name')} {$e('surname')}</strong></p>
                <p>Login: {$e('login')}</p>
                <p>Email: {$e('email')}</p>
                <p>Adres: {$e('street')} {$e('houseNumber')}/{$e('apartmentNumber')}, {$e('city')}, {$e('zipCode')}, {$e('countryName')}</p>
                <p>Telefon: {$e('phoneNumber')}</p>
              </div>";
    }
} else {
    $payload .= "<p>Brak użytkowników w bazie.</p>";
}

$payload .= "</div>";

echo $payload;
