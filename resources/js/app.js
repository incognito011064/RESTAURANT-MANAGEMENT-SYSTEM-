import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector(button.dataset.menuToggle);
            if (!target) return;
            let open;
            if (target.id === 'admin-sidebar') {
                open = target.classList.toggle('-translate-x-full') === false;
                document.querySelector('#admin-overlay')?.classList.toggle('hidden', !open);
            } else {
                open = target.classList.toggle('hidden') === false;
            }
            button.setAttribute('aria-expanded', String(open));
        });
    });

    document.querySelectorAll('[data-modal-open]').forEach((button) => {
        button.addEventListener('click', () => document.querySelector(button.dataset.modalOpen)?.classList.remove('hidden'));
    });
    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => document.querySelector(button.dataset.modalClose)?.classList.add('hidden'));
    });

    const lightbox = document.querySelector('[data-lightbox]');
    document.querySelectorAll('[data-lightbox-image]').forEach((image) => {
        image.addEventListener('click', () => {
            if (!lightbox) return;
            lightbox.querySelector('img').src = image.dataset.lightboxImage;
            lightbox.classList.remove('hidden');
        });
    });

    const revealObserver = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) entry.target.classList.add('is-visible');
    }), { threshold: .08 });
    document.querySelectorAll('.reveal').forEach((element) => revealObserver.observe(element));

    document.querySelectorAll('[data-menu-item]').forEach((card) => {
        card.addEventListener('click', async () => {
            const modal = document.querySelector('#menu-detail-modal');
            if (!modal) return;
            const response = await fetch(card.dataset.menuItem);
            if (!response.ok) return;
            const item = await response.json();
            modal.querySelector('[data-detail-name]').textContent = item.name;
            modal.querySelector('[data-detail-description]').textContent = item.description || '';
            modal.querySelector('[data-detail-ingredients]').textContent = item.ingredients || 'Prepared with the season\'s best ingredients.';
            modal.querySelector('[data-detail-price]').textContent = `${window.restfoodCurrency || '$'}${Number(item.price).toFixed(2)}`;
            modal.querySelector('[data-detail-time]').textContent = item.preparation_time ? `${item.preparation_time} min preparation` : 'Prepared to order';
            modal.querySelector('[data-detail-image]').src = item.image || card.querySelector('img')?.src || '';
            modal.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-auto-dismiss]').forEach((element) => setTimeout(() => element.remove(), 5000));
    if (window.lucide) window.lucide.createIcons();
});
