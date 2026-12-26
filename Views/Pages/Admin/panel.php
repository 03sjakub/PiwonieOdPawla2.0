<div class="ownerStaff">
    <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
            aria-label="Otwórz menu"
            aria-expanded="false"
            aria-controls="ownerSidebar"
    >
        ☰
    </button>
    <aside class="sidebar" id="ownerSidebar">
        <div class="tab active" data-tab="kasa">Kasa</div>
        <div class="tab" data-tab="ruch">Ruch</div>
        <div class="tab" data-tab="sezon">Sezon</div>
        <div class="tab" data-tab="glowna">Główna</div>
        <div class="tab" data-tab="drukuj">Drukuj</div>
        <div class="tab" data-tab="email">Emaile podgląd</div>
    </aside>

    <div class="content">
        <div id="kasa" class="page">
            <div class="card">
                <h1>Kasa</h1>

                <form id="cash-filter-form" >
                    <div class="cash-filters">
                        <div class="form-group">
                            <label for="currencyPanel">Waluta</label>
                            <select name="currencyPanel" id="currencyPanel">
                                <option value="PLN">PLN</option>
                                <option value="EUR">EUR</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="paymentStatus">Status płatności</label>
                            <select name="paymentStatus" id="paymentStatus">
                                <option value="paid">Opłacone</option>
                                <option value="unpaid">Nieopłacone</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="paymentMethod">Metoda płatności</label>
                            <select name="paymentMethod" id="paymentMethod">
                                <option value="">Wszystkie metody płatności</option>
                                <option value="bank_transfer" selected>Przelew na konto</option>
                                <option value="cash_on_delivery">Pobranie</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="includeDeliveryCost">Uwzględnij koszt dostawy</label>
                            <select name="includeDeliveryCost" id="includeDeliveryCost">
                                <option value="0" selected>Nie</option>
                                <option value="1">Tak</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="includeDiscount">Uwzględnij rabaty</label>
                            <select name="includeDiscount" id="includeDiscount">
                                <option value="1" selected>Tak</option>
                                <option value="0">Nie</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="orderYear">Rok</label>
                            <select name="orderYear" id="orderYear">
                                <?php foreach ($orderYears as $year): ?>
                                    <option value="<?= (int) $year ?>"><?= 2000 + (int) $year ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="cash-summary">
                        <div class="cash-summary-label">Wartość:</div>
                        <div class="cash-summary-value" id="cashValue"> </div>
                    </div>

                    <div class="cash-summary">
                        <div class="cash-summary-label">Wartość Rabatow:</div>
                        <div class="cash-summary-value" id="discountValue"> </div>
                    </div>
                </form>
            </div>
        </div>

        <div id="ruch" class="page" style="display:none;">
            <div class="card">
                <h1>Ruch na stronie</h1>

                <?php include __DIR__ . '/traffic.php'; ?>
            </div>
        </div>

        <div id="sezon" class="page" style="display:none;">
            <div class="card">
                <h1>Sezon</h1>

                <?php include __DIR__ . '/season.php'; ?>
            </div>
        </div>

        <div id="glowna" class="page" style="display:none;">
            <div class="card">
                <h1>Główna</h1>

                <?php include __DIR__ . '/homeContent.php'; ?>
            </div>
        </div>

        <div id="drukuj" class="page" style="display:none;">
            <div class="card">
                <h1>Drukuj zapłacone</h1>

                <form method="post" action="" target="_blank">
                    <div class="print-actions">

                        <button type="submit" name="action" value="PrintPaidOrders" class="btn btn-primary">
                            Drukuj zapłacone
                        </button>

                        <button type="submit" name="action" value="PrintCashOnDelivery" class="btn btn-secondary">
                            Drukuj za pobraniem
                        </button>

                    </div>
                </form>
            </div>
        </div>

        <div id="email" class="page" style="display:none;">
            <div class="card">
                <h1>Emaile podgląd</h1>

                <div class="mail-preview-controls">
                    <div class="form-group">
                        <label for="mailTemplate">Szablon</label>
                        <select id="mailTemplate">
                            <?php foreach ($mailLabels as $key => $label): ?>
                                <option value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mailLang">Język</label>
                        <select id="mailLang">
                            <option value="pl">Polski</option>
                            <option value="en">Angielski</option>
                        </select>
                    </div>
                </div>

                <p class="mail-preview-subject" id="mailSubject" role="status"></p>

                <iframe class="mail-preview-frame" id="mailFrame" title="Podgląd maila" sandbox></iframe>
            </div>
        </div>

    </div>

</div>