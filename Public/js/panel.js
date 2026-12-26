document.addEventListener('DOMContentLoaded', function () {

    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('ownerSidebar');

    if (sidebarToggle && sidebar) {
        const closeSidebar = () => {
            sidebar.classList.remove('open');
            sidebarToggle.setAttribute('aria-expanded', 'false');
            sidebarToggle.setAttribute('aria-label', 'Otwórz menu');
            sidebarToggle.textContent = '☰';
        };

        sidebarToggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('open');

            sidebarToggle.setAttribute('aria-expanded', isOpen);
            sidebarToggle.setAttribute(
                'aria-label',
                isOpen ? 'Zamknij menu' : 'Otwórz menu'
            );

            sidebarToggle.textContent = isOpen ? '✕' : '☰';
        });

        sidebar.addEventListener('click', (event) => {
            const tab = event.target.closest('.tab');

            if (tab && window.innerWidth <= 1000) {
                closeSidebar();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 1000) {
                closeSidebar();
            }
        });
    }

    function activateTab(tabId, element = null) {

        document.querySelectorAll('.page').forEach(p => {
            p.style.display = 'none';
        });

        const page = document.getElementById(tabId);
        if (page) {
            page.style.display = 'block';
        }

        document.querySelectorAll('.tab').forEach(t => {
            t.classList.remove('active');
        });

        if (element) {
            element.classList.add('active');
        } else {
            const activeTab = document.querySelector(`.tab[data-tab="${tabId}"]`);
            if (activeTab) activeTab.classList.add('active');
        }

        history.replaceState(null, '', '#' + tabId);
    }

    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', function () {
            activateTab(this.dataset.tab, this);
        });
    });

    const tabId = window.location.hash.replace('#', '');
    activateTab(document.querySelector(`.tab[data-tab="${CSS.escape(tabId)}"]`) ? tabId : 'kasa');

    const form = document.getElementById('cash-filter-form');
    const cashValue = document.getElementById('cashValue');
    const discountValue = document.getElementById('discountValue');
    const currencySelect = document.getElementById('currencyPanel');

    let timeout = null;

    function renderCash(value) {
        const currencyPanel = currencySelect.value;

        cashValue.textContent =
            `${parseFloat(value).toFixed(2)} ${currencyPanel}`;
    }

    function renderDiscount(value) {
        const currencyPanel = currencySelect.value;

        discountValue.textContent =
            `${parseFloat(value).toFixed(2)} ${currencyPanel}`;
    }

    async function updateCash() {
        const formData = new FormData(form);

        try {
            const res = await fetch(window.BASE_URL + '/filterCash', {
                method: 'POST',
                body: formData
            });

            const data = await res.json();

            renderCash(data.cashValue);
            renderDiscount(data.discountValue);

        } catch (err) {
            console.error('Fetch error:', err);
        }
    }

    function debounceUpdate() {
        clearTimeout(timeout);
        timeout = setTimeout(updateCash, 300);
    }

    form.querySelectorAll('select').forEach(el => {
        el.addEventListener('change', debounceUpdate);
    });

    currencySelect.addEventListener('change', updateCash);

    updateCash();
});