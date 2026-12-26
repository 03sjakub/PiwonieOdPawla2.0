<?php
$payload = '
    <header>
    <h1>FAQ – Najczęściej zadawane pytania</h1>
    </header>

    <Main>
        <div class="accordion-item">
        <div class="accordion-header">Jak złożyć zamówienie?</div>
        <div class="accordion-content">
            <p>Aby złożyć zamówienie, wykonaj następujące kroki:</p>
            <ol>
            <li>Przejdź do zakładki <strong>Oferta ' . $offerYear . '</strong> i znajdź piwonię, która Cię interesuje.</li>
            <li>Jeśli chcesz wybrać konkretną odmianę, kolor, bądź przedział cenowy, użyj filtrów:
                <ul>
                    <li>Po wybraniu koloru strona automatycznie się odświeży, wyświetlając piwonie w wybranym kolorze.</li>
                    <li>Po wybraniu przedziału cenowego strona automatycznie się odświeży, wyświetlając piwonie w wybranym przedziale cenowym.</li>
                    <li>Aby znaleźć odmianę, wpisz jej nazwę w wyszukiwarkę i kliknij przycisk <strong>Filtruj</strong>.</li>
                </ul>
            </li>
            <li>Wpisz ilość, a następnie kliknij <strong>Dodaj do koszyka</strong>.</li>
            <li>Po wybraniu produktów, kliknij w ikonę koszyka w górnym pasku menu, aby sprawdzić zawartość koszyka.</li>
            <li>W koszyku możesz modyfikować ilości produktów lub usunąć je całkowicie.</li>
            <li>Jeśli wszystko się zgadza, kliknij <strong>Zamów</strong>, aby przejść do strony finalizacji zamówienia.</li>
            <li>Na stronie finalizacji zamówienia sprawdzisz jeszcze raz produkty w koszyku oraz ich ilości. Możesz również je modyfikować lub usuwać.</li>
            <li>Kliknij <strong>Przejdź do dostawy</strong>, a w zależności od tego, czy masz konto i jesteś zalogowany/a, zostaniesz przekierowany/a do jednej z dwóch stron:
                <ul>
                <li>Jeśli jesteś zalogowany/a, automatycznie uzupełnią się Twoje dane adresowe, które możesz edytować.</li>
                <li>Jeśli nie jesteś zalogowany/a, zostaniesz przekierowany/a na stronę, gdzie będziesz mieć możliwość <strong>zalogowania się, zarejestrowania</strong> lub <strong>kontynuowania bez logowania</strong>. 
                    <ul>
                    <li>Po zalogowaniu się wrócisz do strony z dostawą i płatnością.</li>
                    <li>Jeśli wybierzesz opcję <strong>Kontynuuj bez logowania</strong>, przejdziesz do strony z dostawą i płatnością, ale będziesz musiał/a ręcznie uzupełnić dane adresowe.</li>
                    <li>Jeśli zdecydujesz się na rejestrację, po jej zakończeniu i zalogowaniu zostaniesz wrócisz z powrotem do punktu 4.</li>
                    </ul>
                </li>
                </ul>
            </li>
            <li>Po uzupełnieniu danych dostawy oraz wyborze sposobu płatności i dostawy, kliknij <strong>Przejdź do podsumowania</strong>, aby sprawdzić swoje dane oraz szczegóły zamówienia.</li>
            <li>Na stronie podsumowania sprawdzisz dane adresowe, metodę płatności, metodę dostawy oraz całkowity koszt zamówienia, w tym koszty dostawy.</li>
            <li>Aby zakończyć zamówienie, zaakceptuj regulamin sklepu i kliknij <strong>Zamów</strong>.</li>
            <li>Po pomyślnym złożeniu zamówienia zostaniesz przekierowany/a na stronę z komunikatem <strong>Zamówienie zostało złożone</strong>.</li>
            </ol>
        </div>
        </div>

        <div class="accordion-item">
        <div class="accordion-header">Czy mogę złożyć zamówienie bez zakładania konta?</div>
        <div class="accordion-content">
            <p><strong>Tak</strong>, możesz złożyć zamówienie bez zakładania konta. Jednak założenie konta daje Ci możliwość łatwego śledzenia swoich zamówień na stronie, bez potrzeby polegania wyłącznie na komunikatach e-mail.</p>
            <p>Posiadanie konta umożliwia także automatyczne uzupełnianie danych dostawy przy kolejnych zamówieniach. Możesz je edytować, ale nie musisz ich wprowadzać za każdym razem.</p>
        </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">Czy mogę złożyć zamówienie bez podawania adresu e-mail?</div>
            <div class="accordion-content">
                <p><strong>Nie</strong>, aby złożyć zamówienie wymagane jest podania adresu e-mail. Dzięki temu możemy przesyłać Ci informacje na temat statusu Twojego zamówienia oraz inne ważne powiadomienia.</p>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">Jak założyć konto?</div>
            <div class="accordion-content">
                <p>
                Aby założyć konto:
                </p>
                <ul>
                <li><strong>Na laptopie lub komputerze stacjonarnym:</strong> najedź kursorem na przycisk <strong>Logowanie</strong> w górnym pasku menu, a następnie kliknij <strong>Rejestracja</strong>.</li>
                <li><strong>Na urządzeniu mobilnym:</strong> rozwiń menu, kliknij <strong>Logowanie</strong>, a potem wybierz <strong>Rejestracja</strong>.</li>
                </ul>
                <p>
                Wypełnij formularz rejestracyjny swoimi danymi. <strong>Pamiętaj, że login jest przypisany na stałe do konta i nie można go później zmienić</strong>, dlatego warto dobrze go przemyśleć przed zatwierdzeniem formularza.
                </p>
                <p>
                Jeśli wybrany login jest już zajęty, pojawi się stosowny komunikat – oznacza to, że ktoś inny już założył konto z takim loginem i trzeba wybrać inny.
                </p>
                <p>
                Jeżeli podany adres e-mail jest już powiązany z istniejącym kontem, również zostanie wyświetlony odpowiedni komunikat. W takim przypadku możesz:
                </p>
                <ul>
                <li>przejść do <strong>logowania</strong>, jeśli pamiętasz dane,</li>
                <li>lub skorzystać z opcji <strong>resetowania hasła</strong>, jeśli go nie pamiętasz.</li>
                </ul>
                <p>
                Wszystkie dane wprowadzone w formularzu są automatycznie sprawdzane pod kątem poprawności (np. długość hasła, poprawny format e-maila itp.). W razie wykrycia błędów, zostaną one wyraźnie zaznaczone wraz ze stosownymi komunikatami, aby ułatwić ich poprawienie.
                </p>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">Czy mogę założyć konto bez adresu e-mail?</div>
            <div class="accordion-content">
                <p><strong>Nie</strong>, założenie konta wymaga podania adresu e-mail. Dzięki temu możemy przesyłać Ci informacje na temat statusu Twojego zamówienia oraz inne ważne powiadomienia.</p>
            </div>
        </div>

        <div class="accordion-item">
        <div class="accordion-header">Czy mogę zmienić dane po założeniu konta?</div>
        <div class="accordion-content">
            <p>Tak, po założeniu konta możesz edytować swoje dane — z wyjątkiem loginu, który jest stały i nie podlega modyfikacji.</p>
            <ul>
            <li><strong>Na laptopie:</strong> kliknij na zakładkę <strong>Konto</strong> w górnym pasku.</li>
            <li><strong>Na urządzeniu mobilnym:</strong> rozwiń menu, kliknij dwukrotnie <strong>Konto</strong>.</li>
            </ul>
            <p>Następnie kliknij <strong>Edytuj dane</strong>.</p>
            <p>Po wprowadzeniu zmian kliknij <strong>Zapisz dane</strong>, aby je zapisać.</p>
        </div>
        </div>

        <div class="accordion-item">
        <div class="accordion-header">Czy mogę zmienić hasło?</div>
        <div class="accordion-content">
            <p>Tak, możesz zmienić swoje hasło w dowolnym momencie. W tym celu przejdź do zakładki <strong>Konto</strong>, kliknij <strong>Edytuj hasło</strong>, a następnie:</p>
            <ul>
            <li>Wprowadź swoje <strong>stare hasło</strong>,</li>
            <li>Podaj <strong>nowe hasło</strong>,</li>
            <li>Potwierdź <strong>nowe hasło</strong>,</li>
            <li>Kliknij <strong>Zapisz hasło</strong>.</li>
            </ul>
        </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">Jak zresetować hasło?</div>
            <div class="accordion-content">
                <p>Jeśli nie pamiętasz swojego hasła, możesz je łatwo zresetować:</p>
                <ul>
                <li><strong>Na laptopie:</strong> najedź na <strong>Logowanie</strong> w górnym pasku i kliknij w nie.</li>
                <li><strong>Na urządzeniu mobilnym:</strong> rozwiń menu, kliknij <strong>Logowanie</strong>.</li>
                <li>W formularzu logowania kliknij link <strong>"Nie pamiętasz hasła?"</strong>.</li>
                </ul>
                <p>
                Zostaniesz poproszony/a o podanie adresu e-mail, na który zostało założone konto. 
                Jeśli adres jest poprawny i istnieje w naszej bazie, otrzymasz wiadomość z linkiem do ustawienia nowego hasła.
                </p>
                <p>Kliknij w link z wiadomości e-mail i ustaw nowe hasło. Jeśli wpisane hasło nie spełnia wymagań, system poinformuje Cię o tym odpowiednim komunikatem.</p>
                <p>Link jest ważny przez określony czas — upewnij się, że klikniesz go możliwie jak najszybciej.</p>
                <p>Po przejściu na stronę resetowania wprowadź nowe hasło dwukrotnie, aby potwierdzić jego poprawność, a następnie kliknij <strong>Zmień hasło</strong>.</p>
                <p>Po zapisaniu nowego hasła możesz od razu zalogować się na swoje konto.</p>
            </div>
        </div>


    </Main>';



echo $payload;

