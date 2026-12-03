<?php
$payload = "<div class='users-container'>";

if ($users) {
    foreach ($users as $user) {
        $payload .= "<div class='user-card' onclick=\"window.location.href=url('historiaZamowienOwner?userId={$user['id']}')\">
                <p><strong>{$user['name']} {$user['surname']}</strong></p>
                <p>Login: {$user['login']}</p>
                <p>Email: {$user['email']}</p>
                <p>Adres: {$user['street']} {$user['houseNumber']}/{$user['apartmentNumber']}, {$user['city']}, {$user['zipCode']}, {$user['country']}</p>
                <p>Telefon: {$user['phoneNumber']}</p>
              </div>";
    }
} else {
    $payload .= "<p>Brak użytkowników w bazie.</p>";
}

$payload .= "</div>";

echo $payload;
