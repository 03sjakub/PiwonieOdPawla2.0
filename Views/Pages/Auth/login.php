<?php

$payload = '
<form id="login-form" method="POST">

    <h2>'.$translations['login']['title'].'</h2>

    <div class="form-group">
        <input type="text" id="login" name="login" placeholder=" " required>
        <label for="login">'.$translations['login']['login_label'].'</label>
        <span id="loginError" class="error"></span>
    </div>

    <div class="form-group">
        <div class="input-wrapper">
            <input type="password" id="password" name="password" placeholder=" " required>
            <label for="password">'.$translations['login']['password_label'].'</label>
            <button type="button" class="togglePassword" data-target="password">
                <i class="fas fa-eye"></i>
            </button>
        </div>
        <span id="passwordError" class="error"></span>
    </div>

    <button type="submit" name="submit">
        '.$translations['login']['sumbit_button'].'
    </button>
    
    <div class="social-login">
    
        <a href="'. url('googleAuth') .'" class="google-btn">
    
            <img src="Public/img/google.png" alt="Google">
    
            '.$translations['google']['continue'].'
    
        </a>
    
    </div>

    <div class="forgot-password">
        <a href="#" onclick="document.getElementById(\'forgotModal\').style.display = \'block\'">
            '.$translations['login']['forgot_password'].'
        </a>
    </div>

</form>

<div id="forgotModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="document.getElementById(\'forgotModal\').style.display = \'none\'">&times;</span>

        <h3>'.$translations['login']['forgot_title'].'</h3>

        <form method="POST">
            <input
                type="email"
                name="email"
                placeholder="'.$translations['login']['email_placeholder'].'"
                required
            >

            <button
                type="submit"
                name="forgotPassword"
                value="forgotPassword"
            >
                '.$translations['login']['reset_button'].'
            </button>
        </form>

    </div>
</div>';

echo $payload;