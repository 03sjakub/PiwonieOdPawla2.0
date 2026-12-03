<?php
$payload = '<div id="kontener-informacji">
                <div class="informacje">
                    <h1>' . $translations['contact']['title'] . '</h1>
                    <p>' . $translations['contact']['phone'] . ' 669-468-264</p>
                    <p>' . $translations['contact']['email'] . '  support@piwonieodpawla.com</p>
                    <img src=Public/img/business_card.jpg alt='. $translations['contact']['card'] .' loading="lazy">
                </div>
                     <div class="fb-container">
                        <div id="fb-root"></div>
                        <div id="fb-widget"></div>
                    </div>

            </div>';

echo $payload;