import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const toggles = [...document.querySelectorAll('[data-menu-toggle]')];
    const setMenu = (target, open, restore = false) => {
        const sidebar = target.id === 'admin-sidebar';
        target.classList.toggle(sidebar ? '-translate-x-full' : 'hidden', !open);
        if (sidebar) {
            document.querySelector('#admin-overlay')?.classList.toggle('hidden', !open);
            target.inert = !open && !matchMedia('(min-width: 1024px)').matches;
        }
        const controls = toggles.filter(button => button.dataset.menuToggle === `#${target.id}`);
        controls.forEach(button => {
            button.setAttribute('aria-controls', target.id);
            button.setAttribute('aria-expanded', String(open));
        });
        if (restore) controls.find(button => button.tagName === 'BUTTON' && !target.contains(button))?.focus();
    };
    toggles.forEach(button => {
        const target = document.querySelector(button.dataset.menuToggle);
        if (!target) return;
        button.setAttribute('aria-controls', target.id);
        button.setAttribute('aria-expanded', 'false');
        button.addEventListener('click', () => {
            const open = target.classList.contains(target.id === 'admin-sidebar' ? '-translate-x-full' : 'hidden');
            setMenu(target, open, !open);
        });
    });
    const mobileMenu = document.querySelector('#mobile-menu');
    mobileMenu?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => setMenu(mobileMenu, false, true)));
    const sidebar = document.querySelector('#admin-sidebar');
    const desktopSidebar = matchMedia('(min-width: 1024px)');
    const syncSidebar = () => { if (sidebar) setMenu(sidebar, false); };
    syncSidebar();
    desktopSidebar.addEventListener('change', syncSidebar);
    matchMedia('(min-width: 1280px)').addEventListener('change', () => { if (mobileMenu) setMenu(mobileMenu, false); });

    let activeDialog = null;
    let returnFocus = null;
    let originalOverflow = '';
    let background = [];
    let requestController = null;
    const focusable = dialog => [...dialog.querySelectorAll('button, a[href], input, select, textarea, [tabindex]:not([tabindex="-1"])')]
        .filter(element => !element.disabled && !element.closest('[inert]') && element.getClientRects().length);
    const closeDialog = () => {
        if (!activeDialog) return;
        requestController?.abort();
        activeDialog.classList.add('hidden');
        background.forEach(([element, inert]) => { element.inert = inert; });
        document.body.style.overflow = originalOverflow;
        activeDialog = null;
        if (returnFocus?.isConnected) returnFocus.focus();
    };
    const openDialog = (dialog, trigger) => {
        if (!dialog) return;
        if (activeDialog) closeDialog();
        returnFocus = trigger;
        activeDialog = dialog;
        originalOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        dialog.classList.remove('hidden');
        dialog.setAttribute('tabindex', '-1');
        background = [];
        // Inert siblings at each ancestor level without making the dialog inert.
        for (let node = dialog; node.parentElement && node !== document.body; node = node.parentElement) {
            [...node.parentElement.children].filter(sibling => sibling !== node).forEach(sibling => {
                background.push([sibling, sibling.inert]);
                sibling.inert = true;
            });
        }
        (focusable(dialog)[0] || dialog).focus();
    };
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            if (activeDialog) { event.preventDefault(); closeDialog(); }
            else if (mobileMenu && !mobileMenu.classList.contains('hidden')) setMenu(mobileMenu, false, true);
            else if (sidebar && !desktopSidebar.matches && !sidebar.classList.contains('-translate-x-full')) setMenu(sidebar, false, true);
        }
        if (event.key !== 'Tab' || !activeDialog) return;
        const elements = focusable(activeDialog);
        const first = elements[0], last = elements.at(-1);
        if (!first) { event.preventDefault(); activeDialog.focus(); }
        else if (event.shiftKey && (document.activeElement === first || !elements.includes(document.activeElement))) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && (document.activeElement === last || !elements.includes(document.activeElement))) { event.preventDefault(); first.focus(); }
    });
    document.querySelectorAll('[data-modal-open]').forEach(button => button.addEventListener('click', () => openDialog(document.querySelector(button.dataset.modalOpen), button)));
    document.querySelectorAll('[data-modal-close]').forEach(button => button.addEventListener('click', closeDialog));
    const lightbox = document.querySelector('[data-lightbox]');
    document.querySelectorAll('[data-lightbox-image]').forEach(button => button.addEventListener('click', () => {
        if (!lightbox) return;
        lightbox.querySelector('img').src = button.dataset.lightboxImage;
        lightbox.querySelector('img').alt = button.querySelector('img')?.alt || 'Gallery image';
        openDialog(lightbox, button);
    }));

    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
        if (entry.isIntersecting) entry.target.classList.add('is-visible');
    }), { threshold: .08 });
    document.querySelectorAll('.reveal').forEach(element => observer.observe(element));

    const modal = document.querySelector('#menu-detail-modal');
    let currentCard;
    const loadDish = async card => {
        requestController?.abort();
        const controller = new AbortController();
        requestController = controller;
        const status = modal.querySelector('[data-detail-status]');
        const retry = modal.querySelector('[data-detail-retry]');
        retry.classList.add('hidden');
        status.textContent = 'Loading dish details…';
        modal.querySelector('[data-detail-name]').textContent = card.querySelector('h2, h3')?.textContent || 'Dish details';
        ['description', 'ingredients', 'price', 'time'].forEach(field => { modal.querySelector(`[data-detail-${field}]`).textContent = ''; });
        const image = modal.querySelector('[data-detail-image]');
        image.src = card.querySelector('img')?.src || '';
        image.alt = card.querySelector('img')?.alt || '';
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(card.dataset.menuItem, { signal: controller.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Dish unavailable');
            const item = await response.json();
            if (requestController !== controller || activeDialog !== modal) return;
            modal.querySelector('[data-detail-name]').textContent = item.name;
            modal.querySelector('[data-detail-description]').textContent = item.description || '';
            modal.querySelector('[data-detail-ingredients]').textContent = item.ingredients || "Prepared with the season's best ingredients.";
            modal.querySelector('[data-detail-price]').textContent = `${window.restfoodCurrency || '$'}${Number(item.price).toFixed(2)}`;
            modal.querySelector('[data-detail-time]').textContent = item.preparation_time ? `${item.preparation_time} min preparation` : 'Prepared to order';
            image.src = item.image || card.querySelector('img')?.src || '';
            image.alt = item.name;
            status.textContent = '';
        } catch {
            if (requestController !== controller || activeDialog !== modal) return;
            status.textContent = 'Unable to load this dish. Please try again.';
            retry.classList.remove('hidden');
        } finally { clearTimeout(timeout); }
    };
    document.querySelectorAll('[data-menu-item]').forEach(card => card.addEventListener('click', event => {
        if (!modal) return;
        currentCard = card;
        openDialog(modal, card.querySelector('[data-dish-open]'));
        loadDish(card);
    }));
    modal?.querySelector('[data-detail-retry]')?.addEventListener('click', () => { if (currentCard) loadDish(currentCard); });
    document.querySelectorAll('[data-auto-dismiss]').forEach(element => setTimeout(() => element.remove(), 5000));
    if (window.lucide) window.lucide.createIcons();
});
