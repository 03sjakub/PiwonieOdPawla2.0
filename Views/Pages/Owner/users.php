<?php
$payload = "<div class='users-container'>";
$e = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

if ($users) {
    foreach ($users as $user) {
        $userId = $user->getId();

        $payload .= "<div class='user-card' data-href='" . $e(url_with_params('historiaZamowienOwner', ['userId' => $userId])) . "'>
                <p><strong>{$e($user->getName())} {$e($user->getSurname())}</strong></p>
                <p>Login: {$e($user->getLogin())}</p>
                <p>Email: {$e($user->getEmail())}</p>
                <p>Adres: {$e($user->getStreet())} {$e($user->getHouseNumber())}/{$e($user->getApartmentNumber())}, {$e($user->getCity())}, {$e($user->getZipCode())}, {$e($countryNames[$userId] ?? $user->getCountry())}</p>
                <p>Telefon: {$e($user->getPhoneNumber())}</p>
              </div>";
    }
} else {
    $payload .= "<p>Brak użytkowników w bazie.</p>";
}

$payload .= "</div>";

echo $payload;
