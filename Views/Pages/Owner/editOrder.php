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
            <div>' . htmlspecialchars($item['peonyName']) . '</div>
            <div>
                <input type="hidden" name="newQuantities[' . $item['peonyId'] . '][peonyId]" value="' . $item['peonyId'] . '">
                <input 
                    type="number" 
                    name="newQuantities[' . $item['peonyId'] . '][newQuantity]" 
                    value="' . $item['quantity'] . '" 
                    min="1" 
                    max="' . ($item['availableQuantity'] + $item['quantity']) . '" 
                    data-available="' . ($item['availableQuantity'] + $item['quantity']) . '"
                    class="existing-qty"
                >
                <input type="hidden" name="newQuantities[' . $item['peonyId'] . '][unitPrice]" value="' . $item['unitPrice'] . '">
                <input type="hidden" name="newQuantities[' . $item['peonyId'] . '][totalPrice]" value="' . $item['totalPrice'] . '">
            </div>
            <div>
                <label><input type="checkbox" name="delete[]" value="' . $item['peonyId'] . '"> Usuń</label>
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
                    <option value="' . $p['peonyId'] . '" data-available="' . $p['quantity'] . '">' .
        htmlspecialchars($p['peonyName']) . ' (dostępne: ' . $p['quantity'] . ')</option>';
}
$payload .= '
        </select>
         <h3>Ilość: <input type="number" id="newProductQuantity" name="newProductQuantity" min="1"></h3>

            </div>
        <div class="ord-buttons">
            <button type="submit" name="edytujZamowienie" value="edytujZamowienie" class="btn-ord">Zapisz zmiany</button>
            <button type="button" onclick="window.location.href=\''. url_with_params('szczegolyZamowieniaOwner', ['id' => $orderId]).'\'" class="btn-ord">Powrót</button>
        </div>
    </form>';

echo $payload;