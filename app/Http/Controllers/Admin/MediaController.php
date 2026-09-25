<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $media = Media::with('uploader')->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))->latest()->paginate(24)->withQueryString();

        return view('admin.media.index', compact('media'));
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:6144'], 'alt_text' => ['nullable', 'string', 'max:200']]);
        $file = $data['file'];
        $path = $file->store('media', 'public');
        Media::create(['name' => $file->getClientOriginalName(), 'path' => $path, 'disk' => 'public', 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'alt_text' => $data['alt_text'] ?? null, 'uploaded_by' => $request->user()->id]);
        $logger->log('media', 'uploaded', 'Admin uploaded '.$file->getClientOriginalName().'.');

        return back()->with('success', 'Media uploaded.');
    }

    public function update(Request $request, Media $media, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['alt_text' => ['nullable', 'string', 'max:200'], 'file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:6144']]);
        if ($request->hasFile('file')) {
            $file = $data['file'];
            $oldPath = $media->path;
            $path = $file->store('media', 'public');
            $media->update(['name' => $file->getClientOriginalName(), 'path' => $path, 'mime_type' => $file->getMimeType(), 'size' => $file->getSize()]);
            Storage::disk('public')->delete($oldPath);
            $logger->log('media', 'replaced', 'Admin replaced a media file.');

            return back()->with('success', 'Media file replaced.');
        }
        $media->update($data);
        $logger->log('media', 'updated', 'Admin updated media metadata.');

        return back()->with('success', 'Media metadata updated.');
    }

    public function destroy(Media $media, ActivityLogger $logger): RedirectResponse
    {
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
        $logger->log('media', 'deleted', 'Admin deleted media.');

        return back()->with('success', 'Media deleted.');
    }
}
