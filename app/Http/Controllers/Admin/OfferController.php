<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\OfferRequest;
use App\Models\Offer;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function index(): View
    {
        Offer::whereDate('ends_at', '<', today())->where('is_active', true)->update(['is_active' => false]);

        return view('admin.offers.index', ['offers' => Offer::latest()->paginate(12)]);
    }

    public function create(): View
    {
        return view('admin.offers.form', ['offer' => new Offer]);
    }

    public function store(OfferRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('offers', 'public');
        }
        $offer = Offer::create($data + ['featured' => $request->boolean('featured'), 'is_active' => $request->boolean('is_active', true)]);
        $logger->log('offers', 'created', 'Admin created offer '.$offer->title.'.');

        return redirect()->route('admin.offers.index')->with('success', 'Offer successfully created.');
    }

    public function edit(Offer $offer): View
    {
        return view('admin.offers.form', compact('offer'));
    }

    public function update(OfferRequest $request, Offer $offer, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('offers', 'public');
        }
        if (! $request->hasFile('image')) {
            unset($data['image']);
        }
        $offer->update($data + ['featured' => $request->boolean('featured'), 'is_active' => $request->boolean('is_active')]);
        $logger->log('offers', 'updated', 'Admin updated offer '.$offer->title.'.');

        return redirect()->route('admin.offers.index')->with('success', 'Offer successfully updated.');
    }

    public function destroy(Offer $offer, ActivityLogger $logger): RedirectResponse
    {
        $title = $offer->title;
        $offer->delete();
        $logger->log('offers', 'deleted', 'Admin archived offer '.$title.'.');

        return back()->with('success', 'Offer archived.');
    }
}
