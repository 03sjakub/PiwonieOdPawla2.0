<?php
$payload = '
    <form method="post" action="">
    <input type="hidden" name="order_id" value="' . $orderId . '">
    <div class="pseudo-table">
        <div class="table-head">
            <div>Produkt</div>
            <div>Ilość</div>
            <div>Usuń</div>
        </div>';
foreach ($orderItems as $item) {
    $payload .= '
        <div class="table-row">
            <div>' . htmlspecialchars($item->getPeonyName()) . '</div>
            <div>
                <input type="hidden" name="newQuantities[' . $item->getPeonyId() . '][peonyId]" value="' . $item->getPeonyId() . '">
                <input 
                    type="number" 
                    name="newQuantities[' . $item->getPeonyId() . '][newQuantity]" 
                    value="' . $item->getQuantity() . '" 
                    min="1" 
                    max="' . ($item->getAvailableQuantity() + $item->getQuantity()) . '" 
                    data-available="' . ($item->getAvailableQuantity() + $item->getQuantity()) . '"
                    class="existing-qty"
                >
            </div>
            <div>
                <label><input type="checkbox" name="delete[]" value="' . $item->getPeonyId() . '"> Usuń</label>
            </div>
        </div>';
}
$payload .= '
        </div>
        <div class="add-new-product">
        <h3>Dodaj nowy produkt:</h3>
        <select name="newProductId" class="newProductId">
            <option value="">-- wybierz --</option>';
foreach ($products as $p) {
    $payload .= '
                    <option value="' . $p->getPeonyId() . '" data-available="' . $p->getQuantity() . '">' .
        htmlspecialchars($p->getPeonyName()) . ' (dostępne: ' . $p->getQuantity() . ')</option>';
}
$payload .= '
        </select>
         <h3>Ilość: <input type="number" id="newProductQuantity" name="newProductQuantity" min="1"></h3>

            </div>
        <div class="ord-buttons">
            <button type="submit" name="edytujZamowienie" value="edytujZamowienie" class="btn-ord">Zapisz zmiany</button>
            <button type="button" data-href="'. htmlspecialchars(url_with_params('szczegolyZamowieniaOwner', ['id' => $orderId])).'" class="btn-ord">Powrót</button>
        </div>
    </form>';

echo $payload;