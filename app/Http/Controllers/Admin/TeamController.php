<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chef;
use App\Models\Gallery;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function chefs(): View
    {
        return view('admin.team.chefs', ['chefs' => Chef::orderBy('display_order')->get(), 'chef' => new Chef]);
    }

    public function chefStore(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'position' => ['required', 'string', 'max:100'], 'biography' => ['nullable', 'string', 'max:1000'], 'signature_dish' => ['nullable', 'string', 'max:160'], 'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'], 'display_order' => ['nullable', 'integer', 'min:0']]);
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('chefs', 'public');
        }
        Chef::create($data + ['status' => 'active']);
        $logger->log('chefs', 'created', 'Admin added a chef profile.');

        return back()->with('success', 'Chef profile added.');
    }

    public function chefUpdate(Request $request, Chef $chef, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'position' => ['required', 'string', 'max:100'], 'biography' => ['nullable', 'string', 'max:1000'], 'signature_dish' => ['nullable', 'string', 'max:160'], 'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'], 'status' => ['required', 'in:active,inactive'], 'display_order' => ['nullable', 'integer', 'min:0']]);
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('chefs', 'public');
        }
        if (! $request->hasFile('photo')) {
            unset($data['photo']);
        }
        $chef->update($data);
        $logger->log('chefs', 'updated', 'Admin updated a chef profile.');

        return back()->with('success', 'Chef profile updated.');
    }

    public function chefDestroy(Chef $chef, ActivityLogger $logger): RedirectResponse
    {
        $chef->delete();
        $logger->log('chefs', 'deleted', 'Admin deleted a chef profile.');

        return back()->with('success', 'Chef profile deleted.');
    }

    public function gallery(): View
    {
        return view('admin.team.gallery', ['gallery' => Gallery::orderBy('display_order')->paginate(18), 'image' => new Gallery]);
    }

    public function galleryStore(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['title' => ['nullable', 'string', 'max:150'], 'caption' => ['nullable', 'string', 'max:500'], 'category' => ['required', 'in:Dishes,Cocktails,Interior,Events'], 'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'], 'alt_text' => ['nullable', 'string', 'max:200'], 'display_order' => ['nullable', 'integer', 'min:0']]);
        $data['image'] = $request->file('image')->store('gallery', 'public');
        Gallery::create($data + ['is_active' => true]);
        $logger->log('gallery', 'created', 'Admin uploaded a gallery image.');

        return back()->with('success', 'Gallery image added.');
    }

    public function galleryUpdate(Request $request, Gallery $gallery, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['title' => ['nullable', 'string', 'max:150'], 'caption' => ['nullable', 'string', 'max:500'], 'category' => ['required', 'in:Dishes,Cocktails,Interior,Events'], 'alt_text' => ['nullable', 'string', 'max:200'], 'display_order' => ['nullable', 'integer', 'min:0'], 'is_active' => ['nullable', 'boolean']]);
        $gallery->update($data);
        $logger->log('gallery', 'updated', 'Admin updated a gallery image.');

        return back()->with('success', 'Gallery image updated.');
    }

    public function galleryDestroy(Gallery $gallery, ActivityLogger $logger): RedirectResponse
    {
        $gallery->delete();
        $logger->log('gallery', 'deleted', 'Admin deleted a gallery image.');

        return back()->with('success', 'Gallery image deleted.');
    }
}
