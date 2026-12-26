<?php

$isGoogleRegister = $isGoogleRegister ?? false;
$googleData = $googleData ?? [];

$email = $googleData['email'] ?? '';

?>

<form id="registration-form" method="POST" action="" data-address-form>
    <input type="hidden" name="formAction" value="register">
    <h2><?= $isGoogleRegister ? $translations['google']['complete_account_data'] : $translations['registration']['title']  ?></h2>

    <div class="form-fields">

        <div class="form-group">
            <input
                type="text"
                id="name"
                name="name"
                value="<?= htmlspecialchars($formData['name'] ?? '') ?>"
                placeholder=" "
                required
            >
            <label for="name">
                <?= $translations['form_address_data_labels']['name_label'] ?>
            </label>
            <span id="nameError" class="error"></span>
        </div>


        <div class="form-group">
            <input
                type="text"
                id="surname"
                name="surname"
                value="<?= htmlspecialchars($formData['surname'] ?? '') ?>"
                placeholder=" "
                required
            >
            <label for="surname">
                <?= $translations['form_address_data_labels']['surname_label'] ?>
            </label>
            <span id="surnameError" class="error"></span>
        </div>

        <?php if (!$isGoogleRegister): ?>

            <div class="form-group">
                <input
                        type="text"
                        id="login"
                        name="login"
                        value="<?= htmlspecialchars($formData['login'] ?? '') ?>"
                        placeholder=" "
                        required
                >
                <label for="login">
                    <?= $translations['form_address_data_labels']['login_label'] ?>
                </label>
                <span id="loginError" class="error"></span>
            </div>

            <div class="form-group">

                <div class="input-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder=" "
                        required
                    >

                    <label for="password">
                        <?= $translations['form_address_data_labels']['password_label'] ?>
                    </label>

                    <button
                        type="button"
                        class="togglePassword"
                        data-target="password"
                    >
                        <i class="fas fa-eye"></i>
                    </button>

                </div>

                <span id="passwordError" class="error"></span>

            </div>


            <div class="form-group">

                <div class="input-wrapper">

                    <input
                        type="password"
                        id="confirmPassword"
                        name="confirmPassword"
                        placeholder=" "
                        required
                    >

                    <label for="confirmPassword">
                        <?= $translations['form_address_data_labels']['confirm_password_label'] ?>
                    </label>

                    <button
                        type="button"
                        class="togglePassword"
                        data-target="confirmPassword"
                    >
                        <i class="fas fa-eye"></i>
                    </button>

                </div>

                <span id="confirmPasswordError" class="error"></span>

            </div>

        <?php endif; ?>


        <div class="form-group">

            <input
                type="email"
                id="email"
                name="email"
                placeholder=" "
                value="<?= htmlspecialchars($isGoogleRegister ? $email : ($formData['email'] ?? '')) ?>"
                    <?= $isGoogleRegister ? 'readonly' : '' ?>
                required
            >

            <label for="email">
                <?= $translations['form_address_data_labels']['email_label'] ?>
            </label>

            <span id="emailError" class="error"></span>

        </div>


        <div class="form-group">

            <select
                id="country"
                name="country"
                data-selected="<?= htmlspecialchars($formData['country'] ?? 'PL') ?>"
                required
            >
            </select>

            <label for="country">
                <?= $translations['form_address_data_labels']['country_label'] ?>
            </label>

            <span id="countryError" class="error"></span>

        </div>


        <div class="form-group">

            <input
                type="text"
                id="city"
                name="city"
                value="<?= htmlspecialchars($formData['city'] ?? '') ?>"
                placeholder=" "
                required
            >

            <label for="city">
                <?= $translations['form_address_data_labels']['city_label'] ?>
            </label>

            <span id="cityError" class="error"></span>

        </div>


        <div class="form-group">

            <input
                type="text"
                id="street"
                name="street"
                value="<?= htmlspecialchars($formData['street'] ?? '') ?>"
                placeholder=" "
            >

            <label for="street">
                <?= $translations['form_address_data_labels']['street_label'] ?>
            </label>

            <span id="streetError" class="error"></span>

        </div>


        <div class="form-group">

            <input
                type="text"
                id="houseNumber"
                name="houseNumber"
                value="<?= htmlspecialchars($formData['houseNumber'] ?? '') ?>"
                placeholder=" "
                required
            >

            <label for="houseNumber">
                <?= $translations['form_address_data_labels']['house_number_label'] ?>
            </label>

            <span id="houseNumberError" class="error"></span>

        </div>


        <div class="form-group">

            <input
                type="text"
                id="apartmentNumber"
                name="apartmentNumber"
                value="<?= htmlspecialchars($formData['apartmentNumber'] ?? '') ?>"
                placeholder=" "
            >

            <label for="apartmentNumber">
                <?= $translations['form_address_data_labels']['apartment_number_label'] ?>
            </label>

            <span id="apartmentNumberError" class="error"></span>

        </div>


        <div class="form-group">

            <input
                type="text"
                id="zipCode"
                name="zipCode"
                title="<?= $translations['form_address_data_labels']['zip_code_label'] ?>"
                value="<?= htmlspecialchars($formData['zipCode'] ?? '') ?>"
                placeholder=" "
                required
            >

            <label for="zipCode">
                <?= $translations['form_address_data_labels']['zip_code_label'] ?>
            </label>

            <span id="zipCodeError" class="error"></span>

        </div>

        <div class="form-group phone-group full-width">

            <div class="phone-wrapper">

                <select
                        id="countryCode"
                        name="countryCode"
                        data-selected="<?= htmlspecialchars($_POST['countryCode'] ?? '+48') ?>"
                        required>
                </select>

                <div class="phone-input">

                    <input
                            type="tel"
                            id="phoneNumber"
                            name="phoneNumber"
                            value="<?= htmlspecialchars($formData['phoneNumber'] ?? '') ?>"
                            placeholder=" "
                            required
                    >

                    <label for="phoneNumber">
                        <?= $translations['form_address_data_labels']['phone_number_label'] ?>
                    </label>

                </div>

            </div>

            <span id="phoneNumberError" class="error"></span>

        </div>

        <?php if ($isGoogleRegister): ?>

            <div class="social-login">
                <button type="submit" name="submit">
                    <?= $translations['registration']['submit_button'] ?>
                </button>
                <button type="submit" form="cancel-google-register" class="cancel-btn">
                    <?= $translations['main']['cancel'] ?>
                </button>
            </div>

        <?php endif; ?>


        <?php if (!$isGoogleRegister): ?>

            <div class="social-login">
                <button type="submit">
                    <?= $translations['registration']['submit_button'] ?>
                </button>

                <a href="<?= url('googleAuth') ?>" class="google-btn">
                    <img src="Public/img/google.png" alt="Google">
                    <?= $translations['google']['continue'] ?>
                </a>
            </div>

        <?php endif; ?>


    </div>

</form>

<?php if ($isGoogleRegister): ?>
    <form id="cancel-google-register" method="POST" action="">
        <input type="hidden" name="formAction" value="cancelGoogleRegister">
    </form>
<?php endif; ?>