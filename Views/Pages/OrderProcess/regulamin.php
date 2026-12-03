<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Regulamin – Piwonie od Pawła</title>
  <link rel="stylesheet" href="../css/regulamin.css?v="<?= filemtime('../css/regulamin.css') ?>">

</head>
<body>

<header>
  <h1>Regulamin sklepu internetowego "Piwonie od Pawła"</h1>
</header>

<main>
  <div class="accordion-item">
    <div class="accordion-header">I. Postanowienia ogólne</div>
    <div class="accordion-content">
      <ul>
        <li>1. Sklep internetowy „Piwonie od Pawła” prowadzony jest przez rolnika ryczałtowego, zarejestrowanego jako podmiot profesjonalny pod numerem PL-06/12/14333</li>
        <li>2. Właścicielem sklepu jest Paweł Szymański, adres : Radlin 112, 24-350 Chodel</li>
        <li>3. Sklep oferuje sprzedaż sadzonek piwonii.</li>
        <li>4. Zakupy można realizować jako gość lub poprzez założenie konta w sklepie.</li>
        <li>5. Zamówienia są realizowane wyłącznie na terenie Polski i krajów Unii Europejskiej. Wysyłka poza UE może nastąpić wyłącznie po wcześniejszym kontakcie.</li>
      </ul>
    </div>
  </div>

  <div class="accordion-item">
    <div class="accordion-header">II. Zamówienia i płatności</div>
    <div class="accordion-content">
      <ul>
        <li>1. Klient może składać zamówienia całodobowo poprzez stronę internetową sklepu.</li>
        <li>2. Dostępne formy płatności: przelew, BLIK, pobranie.</li>
        <li>3. Wysyłka zamówień (z wyjątkiem pobrania) następuje dopiero po otrzymaniu całkowitej wpłaty.</li>
        <li>4. Numer konta do wpłaty w PLN 82102031760000590202090777</li>
        <li>5. Numer konta do wpłaty w EUR PL08102031760000510203353695</li>
        <li>6. Numer telefonu do płatności BLIK 669468264</li>
        <li>7. W tytule przelewu proszę podać numer zamówienia</li>
      </ul>
    </div>
  </div>

  <div class="accordion-item">
    <div class="accordion-header">III. Wysyłka i odbiór zamówień</div>
    <div class="accordion-content">
      <ul>
        <li>1. Zamówienia są wysyłane w okresie październik-listopad.</li>
        <li>2. Dostępne formy dostawy:</li>
        <ul>
          <li>Kurier DPD</li>
          <li>Kurier InPost</li>
          <li>Pocztex</li>
          <li>Odbiór osobisty</li>
        </ul>
        <li>3. Czas realizacji dostawy zależy od firmy kurierskiej i wynosi zazwyczaj od 1 do 3 dni roboczych.</li>
      </ul>
    </div>
  </div>

  <div class="accordion-item">
    <div class="accordion-header">IV. Zwroty i reklamacje</div>
    <div class="accordion-content">
      <ul>
        <li>1. Sklep nie akceptuje zwrotów sadzonek.</li>
        <li>2. Reklamacje dotyczące uszkodzeń w trakcie transportu należy składać bezpośrednio do firmy kurierskiej.</li>
        <li>3. Wszystkie sadzonki wysyłane przez sklep są duże, zdrowe i pozbawione uszkodzeń oraz chorób. Każda sadzonka posiada Plant Passport.</li>
      </ul>
    </div>
  </div>

  <div class="accordion-item">
    <div class="accordion-header">V. Ochrona danych osobowych</div>
    <div class="accordion-content">
      <ul>
        <li>1. Dane osobowe klientów są przechowywane w bazie danych sklepu i wykorzystywane wyłącznie do realizacji zamówień.</li>
        <li>2. Sklep nie wysyła newslettera ani treści marketingowych.</li>
        <li>3. Klient ma prawo do wglądu, poprawiania oraz żądania usunięcia swoich danych osobowych.</li>
      </ul>
    </div>
  </div>

  <div class="accordion-item">
    <div class="accordion-header">VI. Postanowienia końcowe</div>
    <div class="accordion-content">
      <ul>
        <li>1. Sklep „Piwonie od Pawła” zastrzega sobie prawo do zmiany regulaminu.</li>
        <li>2. W sprawach nieuregulowanych niniejszym regulaminem mają zastosowanie przepisy prawa polskiego.</li>
        <li>3. Klient składając zamówienie akceptuje powyższy regulamin.</li>
      </ul>
    </div>
  </div>
</main>

<footer>
  &copy; 2025 Piwonie od Pawła. Wszelkie prawa zastrzeżone.
</footer>

<script>
  document.addEventListener("DOMContentLoaded", () => {
    const accordions = document.querySelectorAll(".accordion-item");

    accordions.forEach(item => {
      const header = item.querySelector(".accordion-header");
      const content = item.querySelector(".accordion-content");

      header.addEventListener("click", () => {
        accordions.forEach(other => {
          if (other !== item) {
            other.classList.remove("open");
            other.querySelector(".accordion-content").style.maxHeight = null;
          }
        });

        item.classList.toggle("open");

        if (item.classList.contains("open")) {
          content.style.maxHeight = content.scrollHeight + "px";
        } else {
          content.style.maxHeight = null;
        }
      });
    });
  });
</script>

</body>
</html>
