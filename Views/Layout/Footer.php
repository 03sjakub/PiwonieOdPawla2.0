            <div id="stopka">
                <div class="footer-links">
                    <a href="<?= url('regulamin') ?>" target="_blank" rel="noopener noreferrer">
                        <?= htmlspecialchars($translations['footer']['regulamin']) ?>
                    </a> |
                    <a href="<?= url('kontakt') ?>" target="_blank" rel="noopener noreferrer">
                        <?= htmlspecialchars($translations['footer']['contact']) ?>
                    </a> |
                    <a href="<?= url('FaQ') ?>" target="_blank" rel="noopener noreferrer">FAQ</a>
                </div>

                <div class="footer-copyright">
                    <?= $translations['footer']['copyright'] ?>
                    <a href="https://www.facebook.com/profile.php?id=100092427803891" target="_blank" rel="noopener noreferrer">
                        <img src="<?= asset('Public/img/facebook.svg') ?>" alt="<?= htmlspecialchars($translations['footer']['facebook_alt']) ?>" width="20" height="20">
                    </a>
                </div>
            </div>
        </div>
            <?= $js ?>
            <?= $jsInline ?>
            <?= $jsData ?>
    </body>
</html>

