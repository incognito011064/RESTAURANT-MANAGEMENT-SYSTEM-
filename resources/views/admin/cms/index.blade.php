@extends('layouts.admin')
@php
    $web = $website->keyBy('key');
    $hero = $sections->get('hero');
    $story = $sections->get('story');
    $heroData = $hero?->data ?? [];
@endphp
@section('title', 'Website CMS')
@section('heading', 'Website CMS')
@section('content')
<div class="space-y-6"><div><p class="eyebrow">Content studio</p><h2 class="mt-2 text-3xl font-semibold">Shape the public experience.</h2><p class="mt-3 max-w-2xl text-sm leading-6 text-zinc-500">Every field below is stored in the database and reflected on the public website. No source changes required.</p></div><form method="POST" enctype="multipart/form-data" action="{{ route('admin.cms.update') }}" class="space-y-6">@csrf @method('PUT')<div class="admin-card rounded-2xl p-5 sm:p-7"><div class="mb-6"><p class="section-kicker text-[10px]">Brand & discovery</p><h3 class="mt-2 text-xl">Set the tone.</h3></div><div class="grid gap-5 sm:grid-cols-2"><div><label class="admin-label" for="site_name">Website title</label><input id="site_name" name="site_name" value="{{ old('site_name', $web['site_name']->value ?? 'Restfood') }}" required class="admin-input"></div><div><label class="admin-label" for="logo_text">Logo text</label><input id="logo_text" name="logo_text" value="{{ old('logo_text', $web['logo_text']->value ?? 'RESTFOOD') }}" required class="admin-input"></div><div class="sm:col-span-2"><label class="admin-label" for="tagline">Tagline</label><input id="tagline" name="tagline" value="{{ old('tagline', $web['tagline']->value ?? '') }}" class="admin-input"></div><x-img-input name="logo" label="Logo image" :path="$web['logo_path']->value ?? null" accept="image/jpeg,image/png,image/webp,image/svg+xml" help="Optional. Text logo remains the fallback." /><x-img-input name="favicon" label="Favicon" :path="$web['favicon_path']->value ?? null" accept="image/jpeg,image/png,image/webp,image/x-icon" help="Small tab icon." /><div class="sm:col-span-2"><label class="admin-label" for="meta_description">Meta description</label><textarea id="meta_description" name="meta_description" rows="2" class="admin-textarea">{{ old('meta_description', $web['meta_description']->value ?? '') }}</textarea></div></div></div><div class="admin-card rounded-2xl p-5 sm:p-7"><div class="mb-6"><p class="section-kicker text-[10px]">Theme customization</p><h3 class="mt-2 text-xl">Tune the atmosphere.</h3></div><div class="grid gap-5 sm:grid-cols-4"><div><label class="admin-label" for="primary_color">Primary gold</label><input id="primary_color" name="primary_color" type="text" pattern="#[0-9A-Fa-f]{6}" value="{{ old('primary_color', $web['primary_color']->value ?? '#E5A638') }}" required class="admin-input"></div><div><label class="admin-label" for="secondary_color">Secondary gold</label><input id="secondary_color" name="secondary_color" pattern="#[0-9A-Fa-f]{6}" value="{{ old('secondary_color', $web['secondary_color']->value ?? '#C68223') }}" required class="admin-input"></div><div><label class="admin-label" for="background_color">Background</label><input id="background_color" name="background_color" pattern="#[0-9A-Fa-f]{6}" value="{{ old('background_color', $web['background_color']->value ?? '#0B0B0C') }}" required class="admin-input"></div><div><label class="admin-label" for="text_color">Text</label><input id="text_color" name="text_color" pattern="#[0-9A-Fa-f]{6}" value="{{ old('text_color', $web['text_color']->value ?? '#FFFFFF') }}" required class="admin-input"></div></div></div><div class="admin-card rounded-2xl p-5 sm:p-7"><div class="mb-6"><p class="section-kicker text-[10px]">Homepage · Hero</p><h3 class="mt-2 text-xl">Open with intention.</h3></div><div class="grid gap-5 sm:grid-cols-2"><div class="sm:col-span-2"><label class="admin-label" for="hero_title">Headline</label><input id="hero_title" name="hero_title" value="{{ old('hero_title', $hero?->title) }}" required class="admin-input"></div><div class="sm:col-span-2"><label class="admin-label" for="hero_eyebrow">Badge / eyebrow</label><input id="hero_eyebrow" name="hero_eyebrow" value="{{ old('hero_eyebrow', $hero?->eyebrow) }}" class="admin-input"></div><div class="sm:col-span-2"><label class="admin-label" for="hero_content">Subtitle</label><textarea id="hero_content" name="hero_content" rows="3" class="admin-textarea">{{ old('hero_content', $hero?->content) }}</textarea></div><div><label class="admin-label" for="hero_primary_cta">Primary CTA text</label><input id="hero_primary_cta" name="hero_primary_cta" value="{{ old('hero_primary_cta', $heroData['primary_cta'] ?? '') }}" required class="admin-input"></div><div><label class="admin-label" for="hero_primary_link">Primary CTA link</label><input id="hero_primary_link" name="hero_primary_link" value="{{ old('hero_primary_link', $heroData['primary_link'] ?? '#menu') }}" required class="admin-input"></div><div><label class="admin-label" for="hero_secondary_cta">Secondary CTA text</label><input id="hero_secondary_cta" name="hero_secondary_cta" value="{{ old('hero_secondary_cta', $heroData['secondary_cta'] ?? '') }}" required class="admin-input"></div><div><label class="admin-label" for="hero_secondary_link">Secondary CTA link</label><input id="hero_secondary_link" name="hero_secondary_link" value="{{ old('hero_secondary_link', $heroData['secondary_link'] ?? '#reserve') }}" required class="admin-input"></div><div class="sm:col-span-2"><x-img-input name="hero_image" label="Hero image" :path="$hero?->image" accept="image/jpeg,image/png,image/webp" help="Main banner on the homepage. The current hero is shown above." /></div></div></div><div class="admin-card rounded-2xl p-5 sm:p-7"><div class="mb-6"><p class="section-kicker text-[10px]">Homepage · Story</p><h3 class="mt-2 text-xl">Give the room a point of view.</h3></div><div class="grid gap-5 sm:grid-cols-2"><div><label class="admin-label" for="story_eyebrow">Eyebrow</label><input id="story_eyebrow" name="story_eyebrow" value="{{ old('story_eyebrow', $story?->eyebrow) }}" class="admin-input"></div><div><label class="admin-label" for="story_title">Title</label><input id="story_title" name="story_title" value="{{ old('story_title', $story?->title) }}" class="admin-input"></div><div class="sm:col-span-2"><label class="admin-label" for="story_content">Story copy</label><textarea id="story_content" name="story_content" rows="5" class="admin-textarea">{{ old('story_content', $story?->content) }}</textarea></div><div class="sm:col-span-2"><x-img-input name="story_image" label="Story image" :path="$story?->image" accept="image/jpeg,image/png,image/webp" help="Image in the 'Our story' section. The current story image is shown above." /></div></div></div><div class="admin-card rounded-2xl p-5 sm:p-7"><div class="mb-6"><p class="section-kicker text-[10px]">Contact & location</p><h3 class="mt-2 text-xl">Make it easy to find the table.</h3></div><div class="grid gap-5 sm:grid-cols-2"><div class="sm:col-span-2"><label class="admin-label" for="address">Address</label><input id="address" name="address" value="{{ old('address', $restaurant['address']->value ?? '') }}" required class="admin-input"></div><div><label class="admin-label" for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $restaurant['phone']->value ?? '') }}" required class="admin-input"></div><div><label class="admin-label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $restaurant['email']->value ?? '') }}" required class="admin-input"></div><div class="sm:col-span-2"><label class="admin-label" for="opening_hours">Opening hours</label><textarea id="opening_hours" name="opening_hours" rows="3" required class="admin-textarea">{{ old('opening_hours', $restaurant['opening_hours']->value ?? '') }}</textarea></div><div class="sm:col-span-2"><label class="admin-label" for="map_search">Pin your location</label><input id="map_search" placeholder="Search a place or address, then drop the pin on the map" class="admin-input"><p class="mt-1 text-[10px] text-zinc-600">Search above, then click or drag the marker to set the exact location.</p><div id="rf-map-picker" class="mt-3 h-[320px] w-full overflow-hidden rounded-2xl border border-white/10 grayscale-[.3]"></div><div class="mt-2 flex flex-wrap gap-2 text-[11px] text-zinc-500"><span>Pin:</span><span id="rf-pin-coords">{{ $restaurant['latitude']->value ?? '' }}, {{ $restaurant['longitude']->value ?? '' }}</span></div><p class="gm-badge"></p><input type="hidden" id="latitude" name="latitude" value="{{ old('latitude', $restaurant['latitude']->value ?? '') }}"><input type="hidden" id="longitude" name="longitude" value="{{ old('longitude', $restaurant['longitude']->value ?? '') }}"></div></div></div><div class="flex justify-end"><button class="btn-gold rounded-xl px-7 py-3 text-xs font-bold uppercase tracking-[.12em]">Publish website changes</button></div></form><div class="admin-card rounded-2xl p-5 sm:p-7"><div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"><div><p class="eyebrow">Social links</p><h3 class="mt-1 text-xl">Stay connected.</h3></div><form method="POST" action="{{ route('admin.cms.social.store') }}" class="flex flex-col gap-2 sm:flex-row">@csrf<input name="platform" required class="admin-input !w-auto" placeholder="instagram"><input name="label" class="admin-input !w-auto" placeholder="@restfood"><input name="url" type="url" required class="admin-input !w-auto" placeholder="https://"><button class="rounded-xl border border-white/10 px-4 py-2 text-xs text-zinc-300">Add</button></form></div><div class="mt-5 flex flex-wrap gap-2">@forelse($socialLinks as $link)<div class="flex items-center gap-2 rounded-full border border-white/10 px-3 py-2 text-xs text-zinc-400">{{ $link->platform }} · {{ $link->label }}<form method="POST" action="{{ route('admin.cms.social.destroy', $link) }}">@csrf @method('DELETE')<button class="text-red-300/70" aria-label="Remove link">×</button></form></div>@empty<p class="text-sm text-zinc-600">No social links yet.</p>@endforelse</div></div></div>
@endsection

@push('head')
<style>#map_search { position: relative; z-index: 1; } .gm-badge { margin-top: .5rem; font-size: 10px; color: #71717a; }</style>
@endpush

@push('scripts')
<script data-google-maps-key="{{ config('googlemaps.key') }}">
window.RF_GM_KEY = document.currentScript.dataset.googleMapsKey;

document.addEventListener('DOMContentLoaded', () => {
    const picker = document.getElementById('rf-map-picker');
    const latIn = document.getElementById('latitude');
    const lngIn = document.getElementById('longitude');
    const coords = document.getElementById('rf-pin-coords');
    const search = document.getElementById('map_search');
    if (!picker) return;

    const defLat = parseFloat((latIn && latIn.value) || 40.7218);
    const defLng = parseFloat((lngIn && lngIn.value) || -74.0025);

    const updateCoords = (lat, lng) => {
        if (latIn) latIn.value = lat.toFixed(6);
        if (lngIn) lngIn.value = lng.toFixed(6);
        if (coords) coords.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
    };

    window.__rfGmPicker = () => {
        if (!window.google || !window.google.maps) return;
        const map = new google.maps.Map(picker, { center: { lat: defLat, lng: defLng }, zoom: 15, mapTypeControl: false, fullscreenControl: false });
        const marker = new google.maps.Marker({ position: { lat: defLat, lng: defLng }, map, draggable: true, title: 'Drag to pin' });
        updateCoords(defLat, defLng);
        marker.addListener('dragend', () => {
            const p = marker.getPosition();
            updateCoords(p.lat(), p.lng());
        });
        map.addListener('click', (e) => { marker.setPosition(e.latLng); updateCoords(e.latLng.lat(), e.latLng.lng()); });
        if (search) {
            const autocomplete = new google.maps.places.Autocomplete(search, { types: ['geocode', 'establishment'] });
            autocomplete.bindTo('bounds', map);
            autocomplete.addListener('place_changed', () => {
                const place = autocomplete.getPlace();
                if (!place.geometry) return;
                const loc = place.geometry.location;
                if (place.geometry.viewport) map.fitBounds(place.geometry.viewport);
                else map.setCenter(loc);
                marker.setPosition(loc);
                updateCoords(loc.lat(), loc.lng());
                const b = document.querySelector('.gm-badge');
                if (b) b.textContent = 'Pinned: ' + (place.formatted_address || (loc.lat().toFixed(6) + ', ' + loc.lng().toFixed(6)));
            });
        }
        const b = document.querySelector('.gm-badge');
        if (b) b.textContent = 'Powered by Google Maps';
    };

    if (window.RF_GM_KEY) {
        const s = document.createElement('script');
        s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(window.RF_GM_KEY) + '&loading=async&libraries=places&callback=__rfGmReady';
        s.async = true; s.defer = true;
        window.__rfGmReady = () => window.__rfGmPicker();
        s.onerror = () => { picker.innerHTML = '<div class="flex h-full items-center justify-center bg-[#161619] px-6 text-center text-sm text-red-300">Google Maps could not be loaded. Check the API key and enabled APIs.</div>'; };
        document.head.appendChild(s);
    } else {
        picker.innerHTML = '<div class="flex h-full items-center justify-center bg-[#161619] px-6 text-center text-sm text-zinc-500">Add a Google Maps API key to use the location picker.</div>';
    }
});
</script>
@endpush
