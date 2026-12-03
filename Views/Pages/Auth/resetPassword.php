<?php
$payload = '
        <form id="forgot-password-Form" method="POST">
            <input type="hidden" name="token" value="'. htmlspecialchars($token).'">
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
            <button type="submit" name="forgotpassword" value="forgotpassword">' . $translations['account_edit_password']['change_password'] . '</button>
        </form>';

echo $payload;