<div id="podsumowanie">
    <div id="daneBar">
        <div id="dane">
            <h1><?= $translations['summary']['title']; ?></h1>

            <?php if (isset($_SESSION['app']['dostawa']) && is_array($_SESSION['app']['dostawa'])): ?>

                <h2><?= $translations['form_address_data_labels']['address']; ?>:</h2>

                <ul>
                    <li><strong><?= $translations['form_address_data_labels']['name_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['name']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['surname_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['surname']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['country_label']; ?>:</strong> <?= htmlspecialchars($countryName); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['street_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['street']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['house_number_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['houseNumber']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['apartment_number_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['apartmentNumber']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['zip_code_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['zipCode']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['city_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['city']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['email_label']; ?>:</strong> <?= htmlspecialchars($_SESSION['app']['dostawa']['email']); ?></li>
                    <li><strong><?= $translations['form_address_data_labels']['phone_number_label']; ?>:</strong>
                        <?= htmlspecialchars($_SESSION['app']['dostawa']['countryCode']) . " " . htmlspecialchars($_SESSION['app']['dostawa']['phoneNumber']); ?>
                    </li>
                </ul>

            <?php else: ?>
                <p>Brak danych do dostawy w sesji.</p>
            <?php endif; ?>
        </div>
        <div id="dane">

            <?php if (isset($_SESSION['app']['deliveryMethod'])): ?>

                <h2><?= $translations['delivery_method']['delivery_method']; ?>:</h2>

                <?php if ($_SESSION['app']['deliveryMethod'] === 'dpd'): ?>
                    <img src="Public/img/dpd.jpg" class="ikona" alt="">

                <?php elseif ($_SESSION['app']['deliveryMethod'] === 'own_pickup'): ?>
                    <img src="Public/img/personal_pickup.png" class="ikona" alt="">
                <?php elseif ($_SESSION['app']['deliveryMethod'] === 'inpost'): ?>
                    <img src="Public/img/inpost_logo.jpg" class="ikona" alt="">
                    <?php if (!empty($_SESSION['app']['parcelPoint']['code'])): ?>
                        <p>
                            <strong><?= htmlspecialchars($translations['DoP']['parcel_point'], ENT_QUOTES, 'UTF-8') ?>:</strong>
                            <?= htmlspecialchars($_SESSION['app']['parcelPoint']['code'] . (!empty($_SESSION['app']['parcelPoint']['name']) && $_SESSION['app']['parcelPoint']['name'] !== $_SESSION['app']['parcelPoint']['code'] ? ' – ' . $_SESSION['app']['parcelPoint']['name'] : ''), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                <?php endif; ?>

            <?php endif; ?>

        </div>
        <div id="dane">

            <?php if (isset($_SESSION['app']['paymentMethod'])): ?>

                <h2><?= $translations['payment_method']['payment_method']; ?>:</h2>

                <?php if ($_SESSION['app']['paymentMethod'] === 'bank_transfer'): ?>
                    <h4><?= $translations['payment_method']['bank_transfer']; ?></h4>
                    <img src="Public/img/bank_transfer.jpeg" class="ikona" alt="">

                <?php elseif ($_SESSION['app']['paymentMethod'] === 'cash_on_delivery'): ?>
                    <img src="Public/img/cash_on_delivery.png" class="ikona" alt="">
                <?php endif; ?>

            <?php endif; ?>

        </div>
        <div id="dane">

            <h2><?= $translations['main']['products']; ?>:</h2>

            <div id="produktyLista">

                <?php
                $totalPrice = 0;
                $currency = $_SESSION['user']['currency'];

                if (!empty($_SESSION['app']['koszyk']['items'])):
                    foreach ($_SESSION['app']['koszyk']['items'] as $produkt):

                        $productPrice = ($currency == 'EUR')
                                ? $produkt['priceEUR']
                                : $produkt['pricePLN'];

                        $productTotalPrice = $productPrice * $produkt['quantity'];
                        $totalPrice += $productTotalPrice;
                        ?>

                        <div class="produkt">
                            <div class="produktObrazek">
                                <img src="<?= htmlspecialchars($produkt['imagePath']); ?>" style="width:50px;" alt="">
                            </div>

                            <div class="produktInfo">
                                <p><?= htmlspecialchars($produkt['title']); ?></p>
                                <p><?= $produkt['quantity']; ?> <?= $_SESSION['user']['lang'] == 'pl' ? 'st' : 'pc'; ?></p>
                                <p><?= number_format($productPrice, 2); ?> <?= htmlspecialchars($currency); ?></p>
                            </div>
                        </div>

                    <?php
                    endforeach;
                else:
                    echo '<p'.$translations['main']['no_products_in_order'].'</p>';
                endif;
                ?>

            </div>
        </div>

    </div>
    <div id="ladnyWidok">

        <div id="narzedziaPodsumuwujace">

            <?php if (!empty($_SESSION['app']['koszyk']['items'])): ?>

                <div>
                    <strong>
                        <?= $translations['main']['products']; ?>:
                        <?= number_format($totalPrice, 2); ?>
                        <?= $_SESSION['user']['currency'] === 'EUR' ? 'EUR' : 'zł'; ?>
                    </strong>
                </div>

                <div>
                    <strong>
                        <?= $translations['delivery_method']['delivery']; ?>:
                        <?= number_format($deliveryCost + $additional_fee, 2); ?>
                        <?= $_SESSION['user']['currency'] === 'EUR' ? 'EUR' : 'zł'; ?>
                    </strong>
                </div>

                <div>
                    <strong>
                        <?= $translations['order_details_labels']['to_pay']; ?>:

                        <?php if ($_SESSION['user']['currency'] === 'EUR'): ?>
                            <?= number_format($_SESSION['app']['fullPriceEUR'], 2); ?> EUR
                        <?php else: ?>
                            <?= number_format($_SESSION['app']['fullPricePLN'], 2); ?> zł
                        <?php endif; ?>
                    </strong>
                </div>

                <?php if (($_SESSION['app']['paymentMethod'] ?? '') === 'bank_transfer'): ?>
                    <div class="bank-account">
                        <?= $translations['summary']['transfer_info']; ?><br>
                        <strong><?= bank_account($_SESSION['user']['currency'] ?? 'PLN'); ?></strong>
                    </div>
                <?php endif; ?>

                <form id="regulamin-form" method="post" action="<?= url('info') ?>">

                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Helpers\Csrf::token()) ?>">

                    <div id="regulamin">
                        <label class="checkbox-container">

                            <input type="checkbox" id="accept" name="acceptTerms" value="1">

                            <span class="checkmark"></span>

                            <span class="checkbox-label">
                                <?= $translations['summary']['accept']; ?>
                                <a href="regulamin" target="_blank">
                                    <?= $translations['summary']['statute']; ?>
                                </a>
                                <?= $translations['summary']['shop']; ?>
                            </span>

                        </label>

                        <span id="regulaminError" class="error"></span>
                    </div>

                    <button type="submit" id="order" class="buttonLink">
                        <?= $translations['summary']['order']; ?>
                    </button>

                    <button type="button" class="buttonBack"
                            data-href="<?= url('DoP') ?>">
                        <?= $translations['main']['back']; ?>
                    </button>

                </form>

            <?php endif; ?>

        </div>
    </div>
</div>

<div id="phpCart"
     data-items="<?= htmlspecialchars(json_encode($items), ENT_QUOTES, 'UTF-8') ?>"
     data-total-pln="<?= htmlspecialchars((string)$totalPLN, ENT_QUOTES, 'UTF-8') ?>"
     data-total-eur="<?= htmlspecialchars((string)$totalEUR, ENT_QUOTES, 'UTF-8') ?>">
</div>

<div id="phpMessage"
     data-komunikaty='<?= htmlspecialchars(json_encode($komunikaty ?? []), ENT_QUOTES, "UTF-8") ?>'>
</div>