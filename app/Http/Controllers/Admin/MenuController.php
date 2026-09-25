<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuCategoryRequest;
use App\Http\Requests\MenuItemRequest;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $items = MenuItem::with('category')->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))->latest()->paginate(15)->withQueryString();

        return view('admin.menu.index', compact('items'));
    }

    public function create(): View
    {
        return view('admin.menu.form', ['item' => new MenuItem, 'categories' => MenuCategory::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function store(MenuItemRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->itemData($request);
        $item = MenuItem::create($data);
        $logger->log('menu', 'created', 'Admin added menu item '.$item->name.'.');

        return redirect()->route('admin.menu.index')->with('success', 'Menu item successfully added.');
    }

    public function edit(MenuItem $menu_item): View
    {
        return view('admin.menu.form', ['item' => $menu_item, 'categories' => MenuCategory::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function update(MenuItemRequest $request, MenuItem $menu_item, ActivityLogger $logger): RedirectResponse
    {
        $menu_item->update($this->itemData($request, $menu_item));
        $logger->log('menu', 'updated', 'Admin updated menu item '.$menu_item->name.'.');

        return redirect()->route('admin.menu.index')->with('success', 'Menu item successfully updated.');
    }

    public function destroy(MenuItem $menu_item, ActivityLogger $logger): RedirectResponse
    {
        $name = $menu_item->name;
        $menu_item->delete();
        $logger->log('menu', 'deleted', 'Admin archived menu item '.$name.'.');

        return back()->with('success', 'Menu item archived.');
    }

    public function categories(): View
    {
        return view('admin.menu.categories', ['categories' => MenuCategory::withCount('items')->orderBy('sort_order')->get(), 'category' => new MenuCategory]);
    }

    public function categoryStore(MenuCategoryRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('menu/categories', 'public');
        }
        $category = MenuCategory::create($data + ['is_active' => $request->boolean('is_active', true)]);
        $logger->log('menu', 'category_created', 'Admin added menu category '.$category->name.'.');

        return back()->with('success', 'Category successfully added.');
    }

    public function categoryEdit(MenuCategory $category): View
    {
        return view('admin.menu.categories', ['categories' => MenuCategory::withCount('items')->orderBy('sort_order')->get(), 'category' => $category]);
    }

    public function categoryUpdate(MenuCategoryRequest $request, MenuCategory $category, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('menu/categories', 'public');
        }
        if (! $request->hasFile('image')) {
            unset($data['image']);
        }
        $category->update($data + ['is_active' => $request->boolean('is_active')]);
        $logger->log('menu', 'category_updated', 'Admin updated menu category '.$category->name.'.');

        return redirect()->route('admin.menu.categories')->with('success', 'Category successfully updated.');
    }

    public function categoryDestroy(MenuCategory $category, ActivityLogger $logger): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->withErrors(['category' => 'Move or remove its menu items before archiving this category.']);
        }
        $name = $category->name;
        $category->delete();
        $logger->log('menu', 'category_deleted', 'Admin archived menu category '.$name.'.');

        return back()->with('success', 'Category archived.');
    }

    private function itemData(MenuItemRequest $request, ?MenuItem $item = null): array
    {
        $data = $request->validated();
        $data['dietary_tags'] = collect(explode(',', (string) ($data['dietary_tags'] ?? '')))->map(fn ($tag) => trim($tag))->filter()->values()->all();
        $data['featured'] = $request->boolean('featured');
        $data['available'] = $request->boolean('available');
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('menu/items', 'public');
        } elseif ($item) {
            unset($data['image']);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
