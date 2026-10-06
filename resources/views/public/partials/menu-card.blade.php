<article data-menu-item="{{ route('menu.item', $item) }}" class="group min-w-0 overflow-hidden rounded-2xl border border-white/10 bg-[#161619] reveal">
    <button type="button" data-dish-open aria-haspopup="dialog" aria-controls="menu-detail-modal" class="block h-full w-full text-left transition hover:bg-white/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-4px] focus-visible:outline-[var(--rf-gold)]">
        <span class="block h-36 overflow-hidden sm:h-56">
            <img src="{{ media_url($item->image, 'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=1000&q=85') }}" alt="{{ $item->name }}" loading="lazy" class="image-lift h-full w-full object-cover">
        </span>
        <span class="flex flex-col items-start justify-between gap-2 p-3 sm:flex-row sm:gap-4 sm:p-6">
        <span data-dish-name class="min-w-0 break-words text-sm leading-5 sm:text-xl">{{ $item->name }}</span>
        <span class="shrink-0 text-sm sm:text-lg text-[var(--rf-gold)]">{{ $restaurantSettings['currency_symbol'] ?? '₱' }}{{ money($item->price) }}</span>
        </span>
        <span class="sr-only">View details</span>
    </button>
</article>
