// Both signed-in menus use the same route and Bootstrap collapse conventions.
(() => {
    const nav = document.getElementById('civic-navigation');
    const toggle = document.getElementById('toggle-btn');
    const page = document.querySelector('.civic-sidebar ~ .page');
    const mobile = matchMedia('(max-width: 1194px)');
    if (nav && toggle && page) {
        const close = nav.querySelector('.civic-close');
        toggle.setAttribute('aria-controls', nav.id);
        // front.js owns the toggle. Mirror its state for keyboard users.
        function syncMenu() {
            const open = mobile.matches && nav.classList.contains('show-sm');
            toggle.setAttribute('aria-expanded', mobile.matches ? open : !nav.classList.contains('shrink'));
            page.inert = open;
            if (open && !nav.contains(document.activeElement)) close.focus({preventScroll: true});
        }
        function dismiss() {
            if (!mobile.matches || !nav.classList.contains('show-sm')) return;
            nav.classList.remove('show-sm');
            page.classList.remove('active-sm');
            syncMenu();
            toggle.focus({preventScroll: true});
        }
        close.addEventListener('click', dismiss);
        document.querySelector('.civic-backdrop').addEventListener('click', dismiss);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') dismiss();
        });
        mobile.addEventListener('change', () => {
            nav.classList.remove('show-sm', 'shrink');
            page.classList.remove('active-sm', 'active');
            syncMenu();
        });
        new MutationObserver(syncMenu).observe(nav, {attributes: true, attributeFilter: ['class']});
        syncMenu();
    }

    const current = new URL(location.href);
    const links = Array.from(document.querySelectorAll('#side-main-menu a[href]:not([href^="#"])'))
        .filter(link => link.pathname === current.pathname);

    // Only disambiguate repeated paths. A department or month can change
    // without taking the user out of its section.
    const selected = links.length === 1 ? links[0] : links.find(link => {
        const query = new URL(link.href).searchParams;
        return link.search && Array.from(query).every(([key, value]) =>
            current.searchParams.get(key) === value);
    }) || links.find(link => !link.search);

    if (!selected) return;
    selected.setAttribute('aria-current', 'page');
    selected.parentElement.classList.add('active');
    for (let group = selected.closest('ul.collapse'); group;
         group = group.parentElement.closest('ul.collapse')) {
        group.classList.add('show');
        group.previousElementSibling.setAttribute('aria-expanded', 'true');
        group.parentElement.classList.add('active');
    }
})();
