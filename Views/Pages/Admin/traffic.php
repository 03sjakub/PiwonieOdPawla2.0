<div class="traffic-tiles">
    <div class="traffic-tile">
        <strong id="trafficOnline">–</strong>
        <span>teraz na stronie</span>
    </div>
    <div class="traffic-tile">
        <strong id="trafficVisitors">–</strong>
        <span>odwiedzających dziś</span>
    </div>
    <div class="traffic-tile">
        <strong id="trafficViews">–</strong>
        <span>odsłon dziś</span>
    </div>
</div>

<p class="traffic-status" id="trafficStatus" role="status"></p>

<h2>Odwiedzający w ostatnich <?= \App\Managers\TrafficManager::DAYS ?> dniach</h2>
<div class="traffic-chart" id="trafficDays"></div>

<div class="traffic-lists">
    <section>
        <h2>Co teraz oglądają</h2>
        <ul id="trafficPages"></ul>
    </section>
    <section>
        <h2>Ostatnie wejścia</h2>
        <ul id="trafficLatest"></ul>
    </section>
    <section>
        <h2>Najczęściej oglądane odmiany (<?= \App\Managers\TrafficManager::TOP_DAYS ?> dni)</h2>
        <ul id="trafficProducts"></ul>
    </section>
    <section>
        <h2>Skąd przychodzą (<?= \App\Managers\TrafficManager::TOP_DAYS ?> dni)</h2>
        <ul id="trafficReferrers"></ul>
    </section>
</div>

<p class="traffic-note">„Teraz na stronie” to osoby, które otworzyły jakąś stronę w ostatnich <?= \App\Managers\TrafficManager::ONLINE_MINUTES ?> minutach. Wejścia administratora i robotów nie są liczone.</p>