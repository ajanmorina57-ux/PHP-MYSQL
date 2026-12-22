const adminMenu = document.querySelector('.admin-menu');
const vehicleFilters = document.querySelector('.filter-panel');

if (adminMenu || vehicleFilters) {
    const mobile = window.matchMedia('(max-width: 760px)');
    const setPanels = () => {
        if (adminMenu) adminMenu.open = !mobile.matches;
        if (vehicleFilters) vehicleFilters.open = !mobile.matches;
    };
    setPanels();
    mobile.addEventListener('change', setPanels);
}

const gallery = document.querySelector('[data-gallery]');

if (gallery) {
    const primary = gallery.querySelector('[data-primary-photo]');
    const credit = gallery.querySelector('[data-photo-credit]');
    const links = gallery.querySelectorAll('[data-gallery-photo]');

    links.forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            primary.src = link.href;
            primary.alt = link.dataset.alt;
            links.forEach(photo => photo.removeAttribute('aria-current'));
            link.setAttribute('aria-current', 'true');
            const caption = document.getElementById(link.dataset.credit);
            credit.replaceChildren();
            if (caption) credit.append(caption.content.cloneNode(true));
        });
    });
}

const accountMenu = document.querySelector('.account-menu');
if (accountMenu) {
    document.addEventListener('click', event => {
        if (!accountMenu.contains(event.target)) accountMenu.open = false;
    });
    accountMenu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && accountMenu.open) {
            accountMenu.open = false;
            accountMenu.querySelector('summary').focus();
        }
    });
}
