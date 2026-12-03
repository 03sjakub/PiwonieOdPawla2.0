<div class="okienka">
    <div class="sectionBox">
        <?php  echo  '<h2>' . $translations['login']['sumbit_button'] . '</h2>'; ?>
        <form id="login-form" action="" method="post">
            <div class="form-group">
                <input type="text" id="login" name="login" placeholder=" " required>
                <?php  echo  '<label for="login">' . $translations['login']['login_label'] . '</label>'; ?>
                <span id="loginError" class="error"></span>
            </div>

            <div class="form-group">
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder=" " required>
                    <?php  echo  '<label for="password">' . $translations['login']['password_label'] . '</label>'; ?>
                    <button type="button" class="togglePassword" data-target="password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <span id="passwordError" class="error"></span>
            </div>

            <div class="section-actions">
                <button type="submit" name="submit"> <?php  echo  $translations['login']['sumbit_button']; ?></button>

                <div class="social-login">
                    <a href="<?= url('googleAuth?redirect=checkout'); ?>" class="google-btn"><img src="Public/img/google.png" alt="Google"><?php  echo  $translations['google']['continue']; ?></a>
                </div>
            </div>

            <div class="forgot-password">
                <a href="#" onclick="document.getElementById('forgotModal').style.display = 'block'; return false;">
                    <?= $translations['login']['forgot_password']; ?>
                </a>
            </div>
        </form>
    </div>

    <div id="registerBox" class="sectionBox">
        <?php  echo  '<h2>' . $translations['LoR']['register'] . '</h2>';
        echo '<p>' . $translations['LoR']['register_description'] . '</p>';?>
        <div class="section-actions">
            <button type="submit" name="buttonLink" onclick="window.location.href='rejestracja?orderProcess=1'"> <?php  echo  $translations['LoR']['register']; ?></button>

            <div class="social-login">
                <a href="<?= url('googleAuth?redirect=checkout'); ?>" class="google-btn"><img src="Public/img/google.png" alt="Google"><?php  echo  $translations['google']['continue']; ?></a>
            </div>
        </div>
    </div>

    <div id="guestPurchaseBox" class="sectionBox">
        <?php  echo  '<h2>' . $translations['LoR']['buy_without_loggin'] . '</h2>';
        echo '<p>' . $translations['LoR']['buy_without_loggin_description'] . '</p>';?>
        <div class="section-actions">
            <button type="submit" name="continuebutton" class="continuebutton" onclick="window.location.href='DoP'"> <?php  echo  $translations['LoR']['buy_without_loggin']; ?></button>
            <button type="button" class="buttonBack" onclick="window.location.href='zamowienie'"><?php echo $translations['main']['back']; ?> </button>
        </div>
    </div>
</div>

<div id="forgotModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="document.getElementById('forgotModal').style.display = 'none'">&times;</span>

        <h3><?= $translations['login']['forgot_title']; ?></h3>

        <form method="POST">
            <input
                    type="email"
                    name="email"
                    placeholder="<?= $translations['login']['email_placeholder']; ?>"
                    required
            >

            <button
                    type="submit"
                    name="forgotPassword"
                    value="forgotPassword"
            >
                <?= $translations['login']['reset_button']; ?>
            </button>
        </form>
    </div>
</div>