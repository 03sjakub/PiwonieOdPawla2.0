const language = document.body.dataset.lang;

document.addEventListener('DOMContentLoaded', () => {
    const baner = document.getElementById('baner');
    if (!baner) return;

    const navOffset = baner.offsetTop;

    const stickyNav = () => {
        if (window.scrollY > navOffset) {
            baner.classList.add('sticky');
        } else {
            baner.classList.remove('sticky');
        }
    };

    stickyNav();
    window.addEventListener('scroll', stickyNav);
});

document.addEventListener('DOMContentLoaded', () => {
    const menu = document.querySelector('ul.nav');
    const menuToggle = document.querySelector('.menu-toggle');
    if (!menu || !menuToggle) return;

    const closeMenu = (event) => {
        if (!menu.contains(event.target) && !menuToggle.contains(event.target)) {
            menu.classList.remove('show');
        }
    };

    menuToggle.addEventListener('click', () => menu.classList.toggle('show'));
    document.addEventListener('click', closeMenu);
});

const toggleMobileClass = () => {
    if (window.innerWidth < 1290) {
        document.body.classList.add('mobile');
    } else {
        document.body.classList.remove('mobile');
    }
};
toggleMobileClass();
window.addEventListener('resize', toggleMobileClass);

document.addEventListener('DOMContentLoaded', () => {
    const menuItems = document.querySelectorAll('.nav > li');

    menuItems.forEach(item => {
        const link = item.querySelector(':scope > a');
        const submenu = item.querySelector(':scope > ul');

        if (!submenu || !link) return;

        link.addEventListener('click', (e) => {

            if (!document.body.classList.contains('mobile')) {
                return;
            }

            if (!item.classList.contains('open')) {
                e.preventDefault();
                item.classList.add('open');
            }

        });
    });

    document.addEventListener('click', (e) => {
        menuItems.forEach(item => {

            if (
                item.classList.contains('open') &&
                !item.contains(e.target)
            ) {
                item.classList.remove('open');
            }

        });
    });
});

window.addEventListener('load', () => {
    document.querySelectorAll('.menu-select').forEach(select => {
        const selects = document.querySelectorAll('select[data-choices]');
        const instance = new Choices(select, {
            searchEnabled: false,
            itemSelectText: '',
            shouldSort: false
        });

        const wrapper = select.nextElementSibling;

        if (wrapper && wrapper.classList.contains('choices')) {
            wrapper.classList.add('is-loaded');
        }

        const container = select.closest('.choices');
        if (!container) return;

        const originalHideDropdown = instance.hideDropdown.bind(instance);
        instance.hideDropdown = () => {
            const dropdown = container.querySelector('.choices__list--dropdown');
            if (dropdown) {
                dropdown.classList.add('closing');
                setTimeout(() => {
                    dropdown.classList.remove('closing');
                    originalHideDropdown();
                }, 300);
            } else {
                originalHideDropdown();
            }
        };
    });
});