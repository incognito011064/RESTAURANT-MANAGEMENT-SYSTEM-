<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantSetting;
use App\Models\SocialLink;
use App\Models\WebsiteSection;
use App\Models\WebsiteSetting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CmsController extends Controller
{
    public function index(): View
    {
        return view('admin.cms.index', [
            'sections' => WebsiteSection::orderBy('sort_order')->get()->keyBy('section_key'),
            'website' => WebsiteSetting::orderBy('group')->orderBy('key')->get(),
            'restaurant' => RestaurantSetting::orderBy('key')->get()->keyBy('key'),
            'socialLinks' => SocialLink::orderBy('display_order')->get(),
        ]);
    }

    public function update(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:100'], 'tagline' => ['nullable', 'string', 'max:200'], 'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], 'favicon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,ico', 'max:1024'],
            'meta_description' => ['nullable', 'string', 'max:300'], 'logo_text' => ['required', 'string', 'max:50'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'hero_title' => ['required', 'string', 'max:200'], 'hero_eyebrow' => ['nullable', 'string', 'max:200'],
            'hero_content' => ['nullable', 'string', 'max:1000'], 'hero_primary_cta' => ['required', 'string', 'max:80'],
            'hero_primary_link' => ['required', 'string', 'max:200'], 'hero_secondary_cta' => ['required', 'string', 'max:80'],
            'hero_secondary_link' => ['required', 'string', 'max:200'], 'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'story_eyebrow' => ['nullable', 'string', 'max:150'], 'story_title' => ['nullable', 'string', 'max:200'],
            'story_content' => ['nullable', 'string', 'max:1500'], 'story_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'address' => ['required', 'string', 'max:250'], 'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:150'], 'opening_hours' => ['required', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'], 'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        foreach (['site_name', 'tagline', 'meta_description', 'logo_text', 'primary_color', 'secondary_color', 'background_color', 'text_color'] as $key) {
            WebsiteSetting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? '', 'type' => 'text', 'group' => in_array($key, ['primary_color', 'secondary_color', 'background_color', 'text_color', 'logo_text'], true) ? 'theme' : ($key === 'meta_description' ? 'seo' : 'general')]);
        }
        if ($request->hasFile('logo')) {
            WebsiteSetting::updateOrCreate(['key' => 'logo_path'], ['value' => $request->file('logo')->store('website', 'public'), 'type' => 'text', 'group' => 'theme']);
        }
        if ($request->hasFile('favicon')) {
            WebsiteSetting::updateOrCreate(['key' => 'favicon_path'], ['value' => $request->file('favicon')->store('website', 'public'), 'type' => 'text', 'group' => 'theme']);
        }
        if ($request->hasFile('hero_image')) {
            $data['hero_image'] = $request->file('hero_image')->store('website', 'public');
        }
        $hero = WebsiteSection::firstOrCreate(['section_key' => 'hero']);
        $hero->update([
            'eyebrow' => ($data['hero_eyebrow'] ?? null), 'title' => $data['hero_title'], 'content' => ($data['hero_content'] ?? null),
            'image' => $data['hero_image'] ?? $hero->image, 'data' => ['primary_cta' => $data['hero_primary_cta'], 'primary_link' => $data['hero_primary_link'], 'secondary_cta' => $data['hero_secondary_cta'], 'secondary_link' => $data['hero_secondary_link']],
        ]);
        if ($request->hasFile('story_image')) {
            $data['story_image'] = $request->file('story_image')->store('website', 'public');
        }
        $story = WebsiteSection::firstOrCreate(['section_key' => 'story']);
        $story->update(['eyebrow' => ($data['story_eyebrow'] ?? null), 'title' => ($data['story_title'] ?? null), 'content' => ($data['story_content'] ?? null), 'image' => $data['story_image'] ?? $story->image]);

        foreach (['address', 'phone', 'email', 'opening_hours', 'latitude', 'longitude'] as $key) {
            RestaurantSetting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? '', 'type' => 'text']);
        }
        $logger->log('website', 'updated', 'Admin updated the website content and theme.');

        return back()->with('success', 'Website content and theme saved.');
    }

    public function socialStore(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['platform' => ['required', 'string', 'max:40'], 'label' => ['nullable', 'string', 'max:80'], 'url' => ['required', 'url:http,https', 'max:255']]);
        SocialLink::create($data + ['is_active' => true]);
        $logger->log('website', 'social_link_created', 'Admin added a social link.');

        return back()->with('success', 'Social link added.');
    }

    public function socialDestroy(SocialLink $social_link, ActivityLogger $logger): RedirectResponse
    {
        $social_link->delete();
        $logger->log('website', 'social_link_deleted', 'Admin removed a social link.');

        return back()->with('success', 'Social link removed.');
    }
}
