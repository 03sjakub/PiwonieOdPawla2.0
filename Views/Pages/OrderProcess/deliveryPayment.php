<?php

use App\Core\OrderPricing;

$formCurrency = ($_SESSION['user']['currency'] ?? 'PLN') === 'EUR' ? 'EUR' : 'PLN';
$formPrices = OrderPricing::pricesForForm($formCurrency);
?>

<div id = "DoP">
    <div id="formularze">
        <form id="dop-form" action="" method="POST" data-address-form data-prices="<?= htmlspecialchars(json_encode($formPrices), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="dop_form" value="1">

            <div id="address_form">
                <h2><?php echo $translations['form_address_data_labels']['address']; ?></h2>

                <div class="form-group">
                    <input type="text" id="name" name="name" placeholder=" " value="<?php echo isset($dane['name']) ? htmlspecialchars($dane['name']) : ''; ?>" required>
                    <label for="name"><?php echo $translations['form_address_data_labels']['name_label']; ?></label>
                    <span id="nameError" class="error"></span>
                </div>

                <div class="form-group">
                    <input type="text" id="surname" name="surname" placeholder=" " value="<?php echo isset($dane['surname']) ? htmlspecialchars($dane['surname']) : ''; ?>" required>
                    <label for="surname"><?php echo $translations['form_address_data_labels']['surname_label']; ?></label>
                    <span id="surnameError" class="error"></span>
                </div>

                <div class="form-group">
                    <select
                            id="country"
                            name="country"
                            data-selected="<?= htmlspecialchars($dane['country'] ?? 'PL') ?>"
                            required
                    ></select>

                    <label for="country">
                        <?php echo $translations['form_address_data_labels']['country_label']; ?>
                    </label>

                    <span id="countryError" class="error"></span>
                </div>

                <div class="form-group">
                    <input type="text" id="city" name="city" placeholder=" " value="<?php echo isset($dane['city']) ? htmlspecialchars($dane['city']) : ''; ?>" required>
                    <label for="city"><?php echo $translations['form_address_data_labels']['city_label']; ?></label>
                    <span id="cityError" class="error"></span>
                </div>

                <div class="form-group">
                    <input type="text" id="street" name="street" placeholder=" " value="<?php echo isset($dane['street']) ? htmlspecialchars($dane['street']) : ''; ?>">
                    <label for="street"><?php echo $translations['form_address_data_labels']['street_label']; ?></label>
                    <span id="streetError" class="error"></span>
                </div>

                <div class="form-group">
                    <input type="text" id="houseNumber" name="houseNumber" placeholder=" " value="<?php echo isset($dane['houseNumber']) ? htmlspecialchars($dane['houseNumber']) : ''; ?>">
                    <label for="houseNumber"><?php echo $translations['form_address_data_labels']['house_number_label']; ?></label>
                    <span id="houseNumberError" class="error"></span>
                </div>

                <div class="form-group">
                    <input type="text" id="apartmentNumber" name="apartmentNumber" placeholder=" " value="<?php echo isset($dane['apartmentNumber']) ? htmlspecialchars($dane['apartmentNumber']) : ''; ?>">
                    <label for="apartmentNumber"><?php echo $translations['form_address_data_labels']['apartment_number_label']; ?></label>
                    <span id="apartmentNumberError" class="error"></span>
                </div>

                <div class="form-group">
                    <input
                            type="text"
                            id="zipCode"
                            name="zipCode"
                            placeholder=" "
                            value="<?php echo isset($dane['zipCode']) ? htmlspecialchars($dane['zipCode']) : ''; ?>"
                            required
                    >

                    <label for="zipCode">
                        <?php echo $translations['form_address_data_labels']['zip_code_label']; ?>
                    </label>

                    <span id="zipCodeError" class="error"></span>
                </div>

                <div class="form-group">
                    <input type="email" id="email" name="email" placeholder=" " value="<?php echo isset($dane['email']) ? htmlspecialchars($dane['email']) : ''; ?>" required>
                    <label for="email"><?php echo $translations['form_address_data_labels']['email_label']; ?></label>
                    <span id="emailError" class="error"></span>
                </div>

                <div class="form-group phone-group">

                    <div class="phone-wrapper">

                        <select
                                id="countryCode"
                                name="countryCode"
                                data-selected="<?= htmlspecialchars($dane['countryCode'] ?? '+48') ?>"
                                required
                        ></select>

                        <div class="phone-input">

                            <input
                                    type="tel"
                                    id="phoneNumber"
                                    name="phoneNumber"
                                    placeholder=" "
                                    value="<?= isset($dane['phoneNumber']) ? htmlspecialchars($dane['phoneNumber']) : '' ?>"
                                    required
                            >

                            <label for="phoneNumber">
                                <?= $translations['form_address_data_labels']['phone_number_label']; ?>
                            </label>

                        </div>

                    </div>

                    <span id="phoneNumberError" class="error"></span>

                </div>
            </div>
            <div id="delivery_form">
                <h2><?php echo $translations['delivery_method']['delivery_method']; ?></h2>

                <div class="form-group">

                    <label>
                        <input type="radio" name="deliveryMethod" value="dpd" required>

                        <?php echo $translations['delivery_method']['dpd']; ?>

                        <span id="deliveryPrice">
                          <?= OrderPricing::format($formPrices['delivery']['dpd']['PL'], $formCurrency) ?>
                        </span>
                    </label>

                    <label id="inpostOption">
                        <input type="radio" name="deliveryMethod" value="inpost">

                        <?php echo $translations['delivery_method']['inpost']; ?>

                        <span id="inpostPrice">
                        <?= OrderPricing::format($formPrices['delivery']['inpost']['PL'], $formCurrency) ?>
                    </span>
                    </label>

                    <?php
                    $parcelPoint = $dane['parcelPoint'] ?? ($_SESSION['app']['parcelPoint'] ?? null);
                    $parcelPointCode = is_array($parcelPoint) ? (string) ($parcelPoint['code'] ?? '') : '';
                    $parcelPointName = is_array($parcelPoint) ? (string) ($parcelPoint['name'] ?? '') : '';
                    ?>
                    <div id="inpostPointContainer" style="display: none;">
                        <button
                                type="button"
                                id="chooseInpostPoint"
                                class="inpost-choose-btn"
                                data-api-key="<?= htmlspecialchars(env('FURGONETKA_MAP_KEY', ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-label-choose="<?= htmlspecialchars($translations['DoP']['choose_inpost_point'], ENT_QUOTES, 'UTF-8') ?>"
                                data-label-change="<?= htmlspecialchars($translations['DoP']['change_inpost_point'], ENT_QUOTES, 'UTF-8') ?>"
                        ><?= htmlspecialchars($parcelPointCode !== '' ? $translations['DoP']['change_inpost_point'] : $translations['DoP']['choose_inpost_point'], ENT_QUOTES, 'UTF-8') ?></button>

                        <input type="hidden" name="parcelPointCode" id="parcelPointCode" value="<?= htmlspecialchars($parcelPointCode, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="parcelPointName" id="parcelPointName" value="<?= htmlspecialchars($parcelPointName, ENT_QUOTES, 'UTF-8') ?>">

                        <div id="selectedInpostPoint" class="inpost-selected" data-label="<?= htmlspecialchars($translations['DoP']['parcel_point'], ENT_QUOTES, 'UTF-8') ?>"><?php if ($parcelPointCode !== ''): ?><?= htmlspecialchars($translations['DoP']['parcel_point'] . ': ' . $parcelPointCode . ($parcelPointName !== '' && $parcelPointName !== $parcelPointCode ? ' – ' . $parcelPointName : ''), ENT_QUOTES, 'UTF-8') ?><?php endif; ?></div>

                        <span id="inpostPoint_formError" class="error"></span>
                    </div>

                    <label id="pickupOption">
                        <input type="radio" name="deliveryMethod" value="own_pickup">

                        <?php echo $translations['delivery_method']['own_pickup']; ?>

                        <span>
                            <?= OrderPricing::format($formPrices['delivery']['own_pickup']['PL'], $formCurrency) ?>
                        </span>
                    </label>

                    <span id="delivery_formError" class="error"></span>

                </div>
            </div>


            <div id="payment_form">
                <h2><?php echo $translations['payment_method']['payment_method']; ?></h2>

                <div class="form-group">

                    <label>
                        <input type="radio" name="paymentMethod" value="bank_transfer" required>

                        <?php echo $translations['payment_method']['bank_transfer']; ?>
                    </label>

                    <div
                            id="bankAccountInfo"
                            class="bank-account"
                            data-account-pln="<?= htmlspecialchars(bank_account('PLN')) ?>"
                            data-account-eur="<?= htmlspecialchars(bank_account('EUR')) ?>"
                            hidden
                    >
                        <?= $translations['summary']['transfer_info']; ?><br>
                        <strong id="bankAccountNumber"></strong>
                    </div>

                    <label id="cashOnDeliveryOption">
                        <input type="radio" name="paymentMethod" value="cash_on_delivery">

                        <?php echo $translations['payment_method']['cash_on_delivery']; ?>

                        <span id="cashOnDeliveryPrice">
                            <?= OrderPricing::format($formPrices['cashOnDelivery'], $formCurrency, true) ?>
                        </span>
                    </label>

                    <span id="payment_formError" class="error"></span>

                </div>
            </div>

        </form>
    </div>


    <div id="koszykWidok">
        <div id="koszyk">
            <div id="koszykPodglad">
                <h6 class="koszyk-heading"><?php echo $translations['DoP']['cart_preview']; ?></h6>
                <div class="koszyk-row">
                    <div class="koszyk-header"><?php echo $translations['main']['image']; ?></div>
                    <div class="koszyk-header"><?php echo $translations['main']['product']; ?></div>
                    <div class="koszyk-header"><?php echo $translations['main']['quantity']; ?></div>
                    <div class="koszyk-header"><?php echo $translations['main']['price']; ?></div>
                </div>
            </div>

            <div id="koszykTabela">
                <?php
                $totalPrice = 0;
                $currency = $_SESSION['user']['currency'];

                if (!empty($_SESSION['app']['koszyk']['items'])) {
                    foreach ($_SESSION['app']['koszyk']['items'] as $produkt) {
                        $productPrice = ($currency == 'EUR') ? $produkt['priceEUR'] : $produkt['pricePLN'];
                        $productTotalPrice = $productPrice * $produkt['quantity'];
                        $totalPrice += $productTotalPrice;
                        echo "<div class='koszyk-row'>
                                <div class='koszyk-item'>
                                    <img src=". htmlspecialchars($produkt['imagePath']) ." alt='" . htmlspecialchars($produkt['title']) . "' class='koszyk-img'>
                                </div>
                                <div class='koszyk-item'>" . htmlspecialchars($produkt['title']) . "</div>
                                <div class='koszyk-item'>" . $produkt['quantity'] . "</div>
                                <div class='koszyk-item'>" . number_format($productPrice, 2) . " " . htmlspecialchars($currency) . "</div>
                            </div>";
                    }
                } else {
                    echo "<div class='koszyk-row'><div class='koszyk-item' colspan='4'>" . $translations['your_order']['empty_cart'] . "</div></div>";
                }
                ?>
            </div>


            <div id="narzedziaPodsumuwujace">
                <?php
                if (!empty($_SESSION['app']['koszyk']['items'])):
                    echo '<strong>' . $translations['main']['products'] . ': ' . number_format($totalPrice, 2) . " " . $_SESSION['user']['currency'] . '</strong>';
                    echo '<button type="submit" id="przejdzDoPodsumowaniaButton" form="dop-form">' . $translations['DoP']['proceed_to_summary'] . '</button>';
                    if (!isset($_SESSION['user']['zalogowany']) || $_SESSION['user']['zalogowany'] !== true){
                        echo '<button type="button" name="back" class="buttonBack" data-href="' . url('LoR') . '">'. $translations['main']['back'] .'</button>';
                    }
                    else{
                        echo '<button type="button" name="back" class="buttonBack" data-href="' . url('zamowienie') . '">'. $translations['main']['back'] .'</button>';
                    }

                endif;
                ?>
            </div>
        </div>
    </div>
</div>