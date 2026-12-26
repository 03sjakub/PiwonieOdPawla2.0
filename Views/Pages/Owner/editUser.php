<?php
$countryOptions = '';

foreach ($countryNames as $code => $countryName) {
    $countryOptions .= '<option value="' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '"' . ($code === $customer->getCountry() ? ' selected' : '') . '>'
        . htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8') . '</option>';
}

$payload = '
    <form method="post" class="edit-form-user">
        <input type="hidden" name="id" value="' . htmlspecialchars($customer->getId()) . '">

        <div class="form-group">
            <label for="name">Imię</label>
            <input type="text" name="name" id="name" value="' . htmlspecialchars($customer->getName()) . '">
        </div>

        <div class="form-group">
            <label for="surname">Nazwisko</label>
            <input type="text" name="surname" id="surname" value="' . htmlspecialchars($customer->getSurname()) . '">
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="' . htmlspecialchars($customer->getEmail()) . '">
        </div>

        <div class="form-group">
            <label for="countryCode">Kierunkowy</label>
            <input type="text" name="countryCode" id="countryCode" value="' . htmlspecialchars($customer->getCountryCode()) . '">
        </div>


        <div class="form-group">
            <label for="phoneNumber">Telefon</label>
            <input type="tel" name="phoneNumber" id="phoneNumber" value="' . htmlspecialchars($customer->getPhoneNumber()) . '">
        </div>

        <div class="form-group">
            <label for="city">Miasto</label>
            <input type="text" name="city" id="city" value="' . htmlspecialchars($customer->getCity()) . '">
        </div>

        <div class="form-group">
            <label for="street">Ulica</label>
            <input type="text" name="street" id="street" value="' . htmlspecialchars($customer->getStreet()) . '">
        </div>

        <div class="form-group">
            <label for="houseNumber">Nr domu</label>
            <input type="text" name="houseNumber" id="houseNumber" value="' . htmlspecialchars($customer->getHouseNumber()) . '">
        </div>

        <div class="form-group">
            <label for="apartmentNumber">Nr lokalu</label>
            <input type="text" name="apartmentNumber" id="apartmentNumber" value="' . htmlspecialchars($customer->getApartmentNumber()) . '">
        </div>

        <div class="form-group">
            <label for="zipCode">Kod pocztowy</label>
            <input type="text" name="zipCode" id="zipCode" value="' . htmlspecialchars($customer->getZipCode()) . '">
        </div>

        <div class="form-group">
            <label for="country">Kraj</label>
            <select name="country" id="country">' . $countryOptions . '</select>
        </div>

        <div class="form-group">
            <button type="submit" name="zapiszDane" class="btn-ord">Zapisz zmiany</button>
            <button type="button" data-href="' . htmlspecialchars(url_with_params('szczegolyZamowieniaOwner',
                     ['id' => $customer->getOrderId()])) . '" class="btn-back">
                Powrót
            </button>        
        </div>
    </form>';

echo $payload;