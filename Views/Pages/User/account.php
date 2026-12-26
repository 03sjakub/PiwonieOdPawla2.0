<?php
function daneForm($client, $translations, $countries, $isGoogle) {

    $countryCode = $client->getCountry();

    $lang = $_SESSION['user']['lang'] ?? 'pl';

    $countryName = $countries[$countryCode]['name'][$lang]
        ?? $countryCode;

    $form = '
    <form id="dane-Form" method="POST" action="">
        <h2>' . $translations['account']['data_form_title'] . '</h2>
        <div class="form-fields">
            <div class="form-group">
                <input type="text" id="name" name="name" value="' . htmlspecialchars($client->getName()) . '" readonly class="form-control">    
                <label for="name">' . $translations['form_address_data_labels']['name_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="surname" name="surname" value="' . htmlspecialchars($client->getSurname()) . '" readonly class="form-control">    
                <label for="surname">' . $translations['form_address_data_labels']['surname_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="login" name="login" value="' . htmlspecialchars($client->getLogin()) . '" readonly class="form-control">
                <label for="login">' . $translations['form_address_data_labels']['login_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="email" id="email" name="email" value="' . htmlspecialchars($client->getEmail()) . '" readonly class="form-control">   
                <label for="email">' . $translations['form_address_data_labels']['email_label'] . '</label> 
            </div>
    
            <div class="form-group">
                <input type="text" id="country" name="country" value="' . htmlspecialchars($countryName) . '" readonly class="form-control">
                <label for="country">' . $translations['form_address_data_labels']['country_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="city" name="city" value="' . htmlspecialchars($client->getCity()) . '" readonly class="form-control">
                <label for="city">' . $translations['form_address_data_labels']['city_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="street" name="street" value="' . htmlspecialchars($client->getStreet()) . '" readonly class="form-control">
                <label for="street">' . $translations['form_address_data_labels']['street_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="houseNumber" name="houseNumber" value="' . htmlspecialchars($client->getHouseNumber()) . '" readonly class="form-control">
                <label for="houseNumber">' . $translations['form_address_data_labels']['house_number_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="apartmentNumber" name="apartmentNumber" value="' . htmlspecialchars($client->getApartmentNumber()) . '" readonly class="form-control">
                <label for="apartmentNumber">' . $translations['form_address_data_labels']['apartment_number_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="zipCode" name="zipCode" value="' . htmlspecialchars($client->getZipCode()) . '" readonly class="form-control">
                <label for="zipCode">' . $translations['form_address_data_labels']['zip_code_label'] . '</label>
            </div>
    
            <div class="form-group">
                <input type="text" id="phoneNumber" name="phoneNumber" value="' . htmlspecialchars($client->getCountryCode() . ' ' . $client->getPhoneNumber()) . '" readonly class="form-control">
                <label for="phoneNumber">' . $translations['form_address_data_labels']['phone_number_label'] . '</label>
            </div>
                
            <div class="form-group full-width">
                <button type="submit" name="edit" class="dark-button">
                    ' . $translations['account']['button_edit_data'] . '
                </button>
            
                ' . (empty($isGoogle) ? '
                <button type="submit" name="editemail" class="light-button">
                    ' . $translations['account']['button_edit_email'] . '
                </button>
                <button type="submit" name="editpassword" class="dark-button">
                    ' . $translations['account']['button_edit_password'] . '
                </button>
                ' : '') . '
            </div>
        </div>
    </form>';

    return $form;
}
function edytujForm($client, $translations, $isGoogle) {

    $form = '
    <form id="new-dane-Form" method="POST" action="konto">
        <h2>' . $translations['account_edit_data']['edit_data_form_title'] . '</h2>

        <div class="form-fields">

            <div class="form-group">
                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getName()) . '"
                    required
                >
                <label for="name">' . $translations['form_address_data_labels']['name_label'] . '</label>
                <span id="nameError" class="error"></span>
            </div>


            <div class="form-group">
                <input
                    type="text"
                    id="surname"
                    name="surname"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getSurname()) . '"
                    required
                >
                <label for="surname">' . $translations['form_address_data_labels']['surname_label'] . '</label>
                <span id="surnameError" class="error"></span>
            </div>


            <div class="form-group">
                <input
                    type="text"
                    id="login"
                    name="login"
                    value="' . htmlspecialchars($client->getLogin()) . '"
                    readonly
                    class="form-control"
                >
                <label for="login">' . $translations['form_address_data_labels']['login_label'] . '</label>
            </div>


            <div class="form-group">
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getEmail()) . '"
                    readonly
                    class="form-control"
                >

                <label for="email">' . $translations['form_address_data_labels']['email_label'] . '</label>
                <span id="emailError" class="error"></span>
            </div>


            <div class="form-group">
                <select
                    id="country"
                    name="country"
                    data-selected="' . htmlspecialchars($client->getCountry()) . '"
                    required
                ></select>

                <label for="country">' . $translations['form_address_data_labels']['country_label'] . '</label>
                <span id="countryError" class="error"></span>
            </div>


            <div class="form-group">
                <input
                    type="text"
                    id="city"
                    name="city"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getCity()) . '"
                    required
                >
                <label for="city">' . $translations['form_address_data_labels']['city_label'] . '</label>
                <span id="cityError" class="error"></span>
            </div>


            <div class="form-group">
                <input
                    type="text"
                    id="street"
                    name="street"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getStreet()) . '"
                    required
                >
                <label for="street">' . $translations['form_address_data_labels']['street_label'] . '</label>
                <span id="streetError" class="error"></span>
            </div>


            <div class="form-group">
                <input
                    type="text"
                    id="houseNumber"
                    name="houseNumber"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getHouseNumber()) . '"
                    required
                >
                <label for="houseNumber">' . $translations['form_address_data_labels']['house_number_label'] . '</label>
                <span id="houseNumberError" class="error"></span>
            </div>


            <div class="form-group">
                <input
                    type="text"
                    id="apartmentNumber"
                    name="apartmentNumber"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getApartmentNumber()) . '"
                >
                <label for="apartmentNumber">' . $translations['form_address_data_labels']['apartment_number_label'] . '</label>
                <span id="apartmentNumberError" class="error"></span>
            </div>


            <div class="form-group">
                <input
                    type="text"
                    id="zipCode"
                    name="zipCode"
                    title="' . $translations['form_address_data_labels']['zip_code_label'] . '"
                    placeholder=" "
                    value="' . htmlspecialchars($client->getZipCode()) . '"
                    required
                >
                <label for="zipCode">' . $translations['form_address_data_labels']['zip_code_label'] . '</label>
                <span id="zipCodeError" class="error"></span>
            </div>


            <div class="form-group phone-group">

                <div class="phone-wrapper">

                    <select
                        id="countryCode"
                        name="countryCode"
                        data-selected="' . htmlspecialchars($client->getCountryCode()) . '"
                        required
                    ></select>

                    <div class="phone-input">

                        <input
                            type="tel"
                            id="phoneNumber"
                            name="phoneNumber"
                            title="' . $translations['form_address_data_labels']['phone_number_label'] . '"
                            placeholder=" "
                            value="' . htmlspecialchars($client->getPhoneNumber()) . '"
                            required
                        >

                        <label for="phoneNumber">
                            ' . $translations['form_address_data_labels']['phone_number_label'] . '
                        </label>

                    </div>

                </div>

                <span id="phoneNumberError" class="error"></span>

            </div>


            <div class="form-group full-width">

                <button type="submit" name="update" class="light-button">
                    ' . $translations['account_edit_data']['button_change_data'] . '
                </button>

                <button type="button" name="cancel" data-on-click="goBack" class="dark-button">
                    ' . $translations['main']['cancel'] . '
                </button>

            </div>

        </div>
    </form>';

    return $form;
}

function edytujHaslo($translations) {
    $form = '
    <form id="edit-password-Form" method="POST" action="">
        <h2>' . $translations['account_edit_password']['edit_password_form_title'] . '</h2>
      
        <div class="form-fields">
            <div class="form-group">
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder=" " required>
                    <label for="password">' . $translations['account_edit_password']['old_password_label'] . '</label>
                        <button type="button" id="togglePassword" class="togglePassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>              
                <span id="passwordError" class="error"></span>
            </div>
            <div class="form-group">
                <div class="input-wrapper">
                    <input type="password" id="newpassword" name="newpassword" placeholder=" " required>
                    <label for="newpassword">' . $translations['account_edit_password']['new_password_label'] . '</label>
                        <button type="button" id="togglePassword1" class="togglePassword1">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <span id="newpasswordError" class="error"></span>
            </div>
            <div class="form-group">
                <input type="password" id="confirmpassword" name="confirmpassword" placeholder=" " required>
                <label for="confirmpassword">' . $translations['account_edit_password']['confirm_new_password_label'] . '</label>          
                <span id="confirmpasswordError" class="error"></span>
            </div>
            <div class="form-group full-width">
                <button type="submit" name="updatepassword" class="light-button">' . $translations['account_edit_password']['change_password'] . '</button>
                <button type="button" name="cancel" data-on-click="goBack" class="dark-button">' . $translations['main']['cancel'] . '</button>
            </div>
        </div>
    </form>';
    return $form;
}

function edytujEmail($client, $translations) {
    $form = '
    <form id="edit-email-Form" method="POST" action="">
        <h2>' . $translations['account_edit_email']['edit_email_form_title'] . '</h2>

        <div class="form-fields">
            <div class="form-group">
                <input type="email" id="currentEmail" value="' . htmlspecialchars($client->getEmail()) . '" readonly class="form-control">
                <label for="currentEmail">' . $translations['account_edit_email']['current_email_label'] . '</label>
            </div>
            <div class="form-group">
                                <input type="email" id="newEmail" name="newEmail" placeholder=" " maxlength="100" required>
                <label for="newEmail">' . $translations['account_edit_email']['new_email_label'] . '</label>
                <span id="newEmailError" class="error"></span>
            </div>
            <div class="form-group">
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder=" " required>
                    <label for="password">' . $translations['account_edit_email']['password_label'] . '</label>
                    <button type="button" id="togglePassword" class="togglePassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <span id="passwordError" class="error"></span>
            </div>
            <div class="form-group full-width">
                <button type="submit" name="updateemail" class="light-button">' . $translations['account_edit_email']['change_email'] . '</button>
                <button type="button" name="cancel" data-on-click="goBack" class="dark-button">' . $translations['main']['cancel'] . '</button>
            </div>
        </div>
    </form>';
    return $form;
}

switch($formType) {
    case 'edit':
        echo edytujForm($client, $translations, $isGoogle);
        break;

    case 'editpassword':
        echo edytujHaslo($translations);
        break;

    case 'editemail':
        echo edytujEmail($client, $translations);
        break;

    default:
        echo daneForm($client, $translations, $countries, $isGoogle);
        break;
}