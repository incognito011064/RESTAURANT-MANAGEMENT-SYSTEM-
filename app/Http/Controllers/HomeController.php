<?php

namespace App\Http\Controllers;

use App\Models\Chef;
use App\Models\Gallery;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\Review;
use App\Models\ReservationSeat;
use App\Models\WebsiteSection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $sections = WebsiteSection::query()->where('is_active', true)->orderBy('sort_order')->get()->keyBy('section_key');
        $categories = MenuCategory::query()->where('is_active', true)->with(['items' => fn ($query) => $query->where('available', true)->where('status', 'active')->take(4)])->orderBy('sort_order')->get();
        $featuredItems = MenuItem::query()->with('category')->where('featured', true)->where('available', true)->where('status', 'active')->orderBy('sort_order')->take(6)->get();
        $offers = Offer::query()->live()->where('featured', true)->orderBy('ends_at')->take(3)->get();
        $chefs = Chef::query()->where('status', 'active')->orderBy('display_order')->get();
        $gallery = Gallery::query()->where('is_active', true)->orderBy('display_order')->take(6)->get();
        $reviews = Review::query()->where('status', 'approved')->with('replies')->latest()->take(6)->get();
        $seats = ReservationSeat::query()->where('is_active', true)->orderBy('name')->get();

        return view('public.home', compact('sections', 'categories', 'featuredItems', 'offers', 'chefs', 'gallery', 'reviews', 'seats'));
    }
}
