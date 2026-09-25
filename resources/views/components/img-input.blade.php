@props([
    'name' => 'image',
    'label' => 'Image',
    'id' => null,
    'path' => null,
    'accept' => 'image/jpeg,image/png,image/webp,image/svg+xml',
    'help' => null,
    'required' => false,
])

@php
    $id = $id ?: ('imginput_' . \Illuminate\Support\Str::random(5));
    $current = media_url($path);
@endphp

<div style="margin-bottom:.25rem">
    <label class="admin-label" for="{{ $id }}">{{ $label }}</label>
    @if ($current)
        <details style="margin:.25rem 0 .5rem">
            <summary style="cursor:pointer;font-size:12px;color:#E5A638;font-weight:600;list-style:none;display:inline-block">
                ▸ Current image &nbsp;<span style="color:#71717a;font-weight:400">(click to view)</span>
            </summary>
            <div style="margin-top:.5rem">
                <img id="{{ $id }}_prev" src="{{ $current }}" alt="Current {{ $label }}"
                     style="display:block;max-width:220px;max-height:130px;width:auto;height:auto;object-fit:cover;border-radius:12px;border:1px solid rgba(255,255,255,.12);margin-bottom:.5rem">
                <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $accept }}"
                       @if ($required) required @endif
                       class="admin-input"
                       onchange="window.rfLivePreview && rfLivePreview('{{ $id }}', '{{ $id }}_prev')">
                @if ($help)<p class="mt-1 text-[10px] text-zinc-600">{{ $help }}</p>@endif
            </div>
        </details>
    @else
        <div style="margin:.25rem 0 .5rem">
            <span id="{{ $id }}_prev" style="display:block;font-size:11px;color:#71717a;margin-bottom:.375rem">
                No image set &mdash; select a file below to preview.
            </span>
            <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $accept }}"
                   @if ($required) required @endif
                   class="admin-input"
                   onchange="window.rfLivePreview && rfLivePreview('{{ $id }}', '{{ $id }}_prev')">
            @if ($help)<p class="mt-1 text-[10px] text-zinc-600">{{ $help }}</p>@endif
        </div>
    @endif
</div>

@once
    @push('scripts')
    <script>
        window.rfLivePreview = window.rfLivePreview || function (inputId, previewId) {
            var inp = document.getElementById(inputId);
            var prev = document.getElementById(previewId);
            if (!inp || !prev || !inp.files || !inp.files[0]) return;
            var f = inp.files[0];
            if (f.type && f.type.indexOf('image/') !== 0) return;
            var url = URL.createObjectURL(f);
            if (prev.tagName === 'IMG') { prev.src = url; }
            else { var img = document.createElement('img'); img.style.cssText = 'display:block;max-width:220px;max-height:130px;object-fit:cover;border-radius:12px;border:1px solid rgba(255,255,255,.12);margin-bottom:.5rem'; img.src = url; prev.parentNode.replaceChild(img, prev); }
        };
    </script>
    @endpush
@endonce
