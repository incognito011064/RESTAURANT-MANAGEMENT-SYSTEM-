import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const loadingOverlay = document.querySelector('#admin-loading');
    if (loadingOverlay) {
        const resetLoadingState = () => {
            loadingOverlay.classList.add('hidden');
            loadingOverlay.classList.remove('flex');
            document.querySelectorAll('form[aria-busy="true"]').forEach(form => {
                form.removeAttribute('aria-busy');
                form.querySelectorAll('[data-loading-disabled="true"]').forEach(button => {
                    button.disabled = false;
                    button.removeAttribute('data-loading-disabled');
                });
            });
        };
        window.addEventListener('pageshow', resetLoadingState);
        document.querySelectorAll('form').forEach(form => form.addEventListener('submit', event => {
            if (event.defaultPrevented || form.method.toLowerCase() === 'get' || form.dataset.noLoading !== undefined) return;
            form.setAttribute('aria-busy', 'true');
            form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])').forEach(button => {
                if (!button.disabled) {
                    button.disabled = true;
                    button.dataset.loadingDisabled = 'true';
                }
            });
            loadingOverlay.classList.remove('hidden');
            loadingOverlay.classList.add('flex');
        }));
    }
    document.querySelectorAll('[data-decision-dismiss]').forEach(button => button.addEventListener('click', () => {
        button.closest('[data-decision-popup]')?.remove();
    }));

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
        if (activeDialog === modal && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            event.preventDefault();
            navigateDish(event.key === 'ArrowRight' ? 1 : -1);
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
    const menuCards = [...document.querySelectorAll('[data-menu-item]')];
    let currentCard;
    let currentIndex = -1;
    const modalPanel = modal?.querySelector('.max-w-3xl');
    let previousDishButton;
    let nextDishButton;
    if (modalPanel) {
        modalPanel.classList.add('relative');
        const navigation = document.createElement('div');
        navigation.className = 'flex items-center justify-between border-b border-white/10 px-5 py-3';
        previousDishButton = document.createElement('button');
        previousDishButton.type = 'button';
        previousDishButton.textContent = '← Previous dish';
        previousDishButton.setAttribute('aria-label', 'Previous dish');
        previousDishButton.className = 'rounded-lg px-3 py-2 text-sm text-[var(--rf-gold)] hover:bg-white/5 disabled:cursor-not-allowed disabled:opacity-40';
        nextDishButton = document.createElement('button');
        nextDishButton.type = 'button';
        nextDishButton.textContent = 'Next dish →';
        nextDishButton.setAttribute('aria-label', 'Next dish');
        nextDishButton.className = 'rounded-lg px-3 py-2 text-sm text-[var(--rf-gold)] hover:bg-white/5 disabled:cursor-not-allowed disabled:opacity-40';
        navigation.append(previousDishButton, nextDishButton);
        modalPanel.prepend(navigation);
        modalPanel.style.touchAction = 'pan-y';
    }
    const updateDishNavigation = () => {
        if (previousDishButton) previousDishButton.disabled = currentIndex <= 0;
        if (nextDishButton) nextDishButton.disabled = currentIndex < 0 || currentIndex >= menuCards.length - 1;
    };
    const navigateDish = direction => {
        const nextIndex = currentIndex + direction;
        if (nextIndex < 0 || nextIndex >= menuCards.length) return;
        currentIndex = nextIndex;
        currentCard = menuCards[currentIndex];
        updateDishNavigation();
        loadDish(currentCard);
    };
    const loadDish = async card => {
        requestController?.abort();
        const controller = new AbortController();
        requestController = controller;
        const status = modal.querySelector('[data-detail-status]');
        const retry = modal.querySelector('[data-detail-retry]');
        retry.classList.add('hidden');
        status.textContent = 'Loading dish details…';
        modal.querySelector('[data-detail-name]').textContent = card.querySelector('[data-dish-name]')?.textContent || 'Dish details';
        ['description', 'ingredients', 'price', 'time', 'category', 'tags', 'featured'].forEach(field => { modal.querySelector(`[data-detail-${field}]`).textContent = ''; });
        const image = modal.querySelector('[data-detail-image]');
        image.removeAttribute('src');
        image.classList.add('hidden');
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
            modal.querySelector('[data-detail-price]').textContent = `${window.restfoodCurrency || '₱'}${Number(item.price).toFixed(2)}`;
            modal.querySelector('[data-detail-time]').textContent = item.preparation_time ? `${item.preparation_time} min preparation` : 'Prepared to order';
            modal.querySelector('[data-detail-category]').textContent = item.category?.name || '';
            modal.querySelector('[data-detail-tags]').textContent = (item.dietary_tags || []).join(' ? ');
            modal.querySelector('[data-detail-featured]').textContent = item.featured ? "Chef's pick" : '';
            if (item.image) image.src = item.image;
            image.classList.toggle('hidden', !item.image);
            image.alt = item.name;
            status.textContent = '';
        } catch {
            if (requestController !== controller || activeDialog !== modal) return;
            status.textContent = 'Unable to load this dish. Please try again.';
            retry.classList.remove('hidden');
        } finally { clearTimeout(timeout); }
    };
    menuCards.forEach(card => card.addEventListener('click', event => {
        if (!modal) return;
        currentCard = card;
        currentIndex = menuCards.indexOf(card);
        updateDishNavigation();
        openDialog(modal, card.querySelector('[data-dish-open]'));
        loadDish(card);
    }));
    previousDishButton?.addEventListener('click', () => navigateDish(-1));
    nextDishButton?.addEventListener('click', () => navigateDish(1));
    if (modalPanel) {
        let swipeStart = null;
        modalPanel.addEventListener('pointerdown', event => {
            if (!event.isPrimary || event.target.closest('button, a')) return;
            swipeStart = { x: event.clientX, y: event.clientY, pointerId: event.pointerId };
        });
        modalPanel.addEventListener('pointerup', event => {
            if (!swipeStart || event.pointerId !== swipeStart.pointerId) return;
            const deltaX = event.clientX - swipeStart.x;
            const deltaY = event.clientY - swipeStart.y;
            swipeStart = null;
            if (Math.abs(deltaX) < 50 || Math.abs(deltaX) <= Math.abs(deltaY)) return;
            navigateDish(deltaX < 0 ? 1 : -1);
        });
        modalPanel.addEventListener('pointercancel', () => { swipeStart = null; });
    }
    modal?.querySelector('[data-detail-retry]')?.addEventListener('click', () => { if (currentCard) loadDish(currentCard); });
    document.querySelectorAll('[data-auto-dismiss]').forEach(element => setTimeout(() => element.remove(), 5000));
    if (window.lucide) window.lucide.createIcons();
});
