document.addEventListener("DOMContentLoaded", function () {
    const page = document.getElementById("ruch");

    if (!page) {
        return;
    }

    const REFRESH = 10000;
    const PAUSE_AFTER = 45 * 60 * 1000;
    const status = document.getElementById("trafficStatus");
    let lastActivity = Date.now();
    let loading = false;

    function isVisible() {
        return page.style.display !== "none" && !document.hidden;
    }

    function setText(id, value) {
        document.getElementById(id).textContent = value;
    }

    function renderList(id, rows, value) {
        const items = rows.map(function (row) {
            const item = document.createElement("li");
            const name = document.createElement("span");
            const count = document.createElement("strong");

            name.textContent = row.name;
            count.textContent = row[value];
            item.append(name, count);

            return item;
        });

        if (!items.length) {
            const empty = document.createElement("li");
            empty.textContent = "Brak danych";
            items.push(empty);
        }

        document.getElementById(id).replaceChildren(...items);
    }

    function renderDays(days) {
        const max = Math.max(1, ...days.map(day => day.visitors));
        const chart = document.getElementById("trafficDays");
        const firstLoad = !chart.children.length;

        chart.replaceChildren(...days.map(function (day) {
            const column = document.createElement("div");
            const value = document.createElement("strong");
            const bar = document.createElement("div");
            const label = document.createElement("span");
            const date = day.day.slice(8) + "." + day.day.slice(5, 7);

            column.className = "traffic-day";
            column.title = date + ": odwiedzający " + day.visitors + ", odsłony " + day.views;
            value.textContent = day.visitors;
            bar.className = "traffic-bar";
            bar.style.height = Math.round(day.visitors / max * 120) + "px";
            label.textContent = date;
            column.append(value, bar, label);

            return column;
        }));

        if (firstLoad) {
            chart.scrollLeft = chart.scrollWidth;
        }
    }

    async function load() {
        if (loading || !isVisible()) {
            return;
        }

        if (Date.now() - lastActivity > PAUSE_AFTER) {
            status.textContent = "Odświeżanie wstrzymane. Kliknij, aby wznowić.";
            return;
        }

        loading = true;

        try {
            const response = await fetch(window.BASE_URL + "/ruch");

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const data = await response.json();

            setText("trafficOnline", data.online);
            setText("trafficVisitors", data.today.visitors);
            setText("trafficViews", data.today.views);
            renderDays(data.days);
            renderList("trafficPages", data.pages, "visitors");
            renderList("trafficLatest", data.latest, "time");
            renderList("trafficProducts", data.products, "visitors");
            renderList("trafficReferrers", data.referrers, "visitors");
            status.textContent = "Odświeżono o " + new Date().toLocaleTimeString("pl-PL");
        } catch (error) {
            status.textContent = "Nie udało się wczytać ruchu. Odśwież stronę.";
        } finally {
            loading = false;
        }
    }

    ["click", "keydown"].forEach(function (type) {
        document.addEventListener(type, function () {
            const paused = Date.now() - lastActivity > PAUSE_AFTER;
            lastActivity = Date.now();

            if (paused) {
                load();
            }
        });
    });

    document.querySelector('.tab[data-tab="ruch"]').addEventListener("click", () => setTimeout(load));
    document.addEventListener("visibilitychange", load);
    setInterval(load, REFRESH);
    setTimeout(load);
});