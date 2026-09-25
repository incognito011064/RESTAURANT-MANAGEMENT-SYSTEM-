<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $categories = MenuCategory::query()->where('is_active', true)->orderBy('sort_order')->get();
        $items = MenuItem::query()->with('category')->where('available', true)->where('status', 'active')
            ->when($request->filled('category'), fn ($query) => $query->whereHas('category', fn ($category) => $category->where('slug', $request->string('category'))))
            ->when($request->filled('dietary'), fn ($query) => $query->whereJsonContains('dietary_tags', $request->string('dietary')))
            ->when($request->filled('search'), fn ($query) => $query->where(function ($search) use ($request) {
                $term = $request->string('search');
                $search->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%");
            }))
            ->orderByDesc('featured')->orderBy('sort_order')->paginate(12)->withQueryString();

        return view('public.menu', compact('categories', 'items'));
    }

    public function show(MenuItem $item)
    {
        abort_unless($item->available && $item->status === 'active', 404);

        $data = $item->load('category')->toArray();
        $data['image'] = media_url($item->image);

        return response()->json($data);
    }
}
