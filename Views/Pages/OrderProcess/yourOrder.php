<div id="zamowienie">
    <h6 class="summary summaryTittle">
        <?= $translations['your_order']['your_cart'] ?>
    </h6>

    <div id="koszykLista">

        <?php if (!empty($items)): ?>

            <?php foreach ($items as $produkt): ?>

                <?php
                $productPrice = ($currency === 'PLN')
                    ? $produkt['pricePLN']
                    : $produkt['priceEUR'];

                $currencySymbol = ($currency === 'PLN') ? 'zł' : '€';
                ?>

                <div class="koszyk-item" data-peony-id="<?= $produkt['peonyId'] ?>">

                    <img src="<?= htmlspecialchars($produkt['imagePath']) ?>"
                         alt="<?= htmlspecialchars($produkt['title']) ?>">

                    <div class="koszyk-info">

                        <h4><?= htmlspecialchars($produkt['title']) ?></h4>

                        <?php if ($produkt['availableStock'] > 1): ?>

                            <form method="post" class="quantity-form" data-prevent-submit>

                                <label><?= $translations['main']['quantity'] ?>:</label>

                                <?php
                                $maxSelect = min(9, (int)$produkt['availableStock']);
                                ?>

                                <select name="newQuantity"
                                        class="quantity-select"
                                        data-peony-id="<?= $produkt['peonyId'] ?>"
                                        data-available-stock="<?= $produkt['availableStock'] ?>"
                                        data-product-name="<?= htmlspecialchars($produkt['title'], ENT_QUOTES, 'UTF-8') ?>"

                                        style="display: <?= ($produkt['quantity'] > 9 ? 'none' : 'inline-block') ?>;">

                                    <?php for ($i = 1; $i <= $maxSelect; $i++): ?>
                                        <option value="<?= $i ?>" <?= $produkt['quantity'] == $i ? 'selected' : '' ?>>
                                            <?= $i ?>
                                        </option>
                                    <?php endfor; ?>

                                    <?php if ($produkt['availableStock'] > 9): ?>
                                        <option value="custom" <?= $produkt['quantity'] > 9 ? 'selected' : '' ?>>
                                            9+
                                        </option>
                                    <?php endif; ?>

                                </select>

                                <input type="number"
                                       name="customQuantity"
                                       class="custom-quantity-input"
                                       value="<?= $produkt['quantity'] > 9 ? $produkt['quantity'] : '' ?>"
                                       min="1"
                                       max="<?= $produkt['availableStock'] ?>"
                                       data-peony-id="<?=  $produkt['peonyId']  ?>"
                                       data-available-stock="<?= $produkt['availableStock'] ?>"
                                       data-product-name="<?= htmlspecialchars($produkt['title'], ENT_QUOTES, 'UTF-8') ?>"
                                       style="display: <?= ($produkt['quantity'] > 9 ? 'inline-block' : 'none') ?>;">

                                <div class="quantity-message"></div>

                            </form>

                        <?php else: ?>

                            <p>
                                <?= $translations['main']['quantity'] ?>: <strong>1</strong>
                                <span style="color:#999; font-size:12px;">
                                    (<?= $translations['your_order']['last_piece'] ?? 'ostatnia sztuka' ?>)
                                </span>
                            </p>

                        <?php endif; ?>

                        <p>
                            <?= $translations['main']['price'] ?>:
                            <?= number_format($productPrice, 2) . ' ' . $currencySymbol ?>
                        </p>

                    </div>

                    <form method="post" class="usun-form">

                        <button type="button"
                                class="usun-btn"
                                data-on-click="removeFromOrderCart" data-arg="<?= (int) $produkt['peonyId'] ?>">
                            🗑
                        </button>

                        <button type="submit" style="display:none;" id="submitBtn"></button>

                    </form>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p><?= $translations['main']['no_products_in_order'] ?></p>

        <?php endif; ?>

    </div>

    <div class="summary summaryToBePaid">

        <h6 class="summaryPrice">
            <?= $translations['your_order']['total'] ?>:

            <span id="totalValue"
                  data-pln="<?= $totalPLN ?>"
                  data-eur="<?= $totalEUR ?>">

                <?= $currency === 'PLN'
                        ? number_format($totalPLN, 2, '.', '') . ' PLN'
                        : number_format($totalEUR, 2, '.', '') . ' EUR' ?>
            </span>
        </h6>

        <div class="buttons">
            <button type="button"
                    id="buttonBack"
                    data-href="<?= url('zamow') ?>">
                <?= $translations['main']['back'] ?>
            </button>

            <a href="<?= url('zamowienie') ?>?dalej=1">
                <button id="przejdzDoDostawy">
                    <?= $translations['your_order']['go_to_delivery'] ?>
                </button>
            </a>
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