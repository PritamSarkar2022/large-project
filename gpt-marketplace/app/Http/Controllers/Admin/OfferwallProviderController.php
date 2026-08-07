<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfferwallProvider;
use Illuminate\Http\Request;

class OfferwallProviderController extends Controller
{
    public function index()
    {
        $providers = OfferwallProvider::latest()->get();
        return view('admin.offerwall-providers.index', compact('providers'));
    }

    public function create()
    {
        return view('admin.offerwall-providers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'api_url' => 'required|url',
            'api_key' => 'required|string',
            'secret_key' => 'nullable|string',
            'is_active' => 'boolean',
            'reward_percentage' => 'nullable|numeric|min:0|max:100',
            'hold_days' => 'nullable|integer|min:0|max:90',
        ]);

        OfferwallProvider::create($validated);

        return redirect()->route('admin.offerwall-providers.index')
            ->with('success', 'Offerwall provider created successfully.');
    }

    public function show(OfferwallProvider $offerwallProvider)
    {
        return view('admin.offerwall-providers.show', compact('offerwallProvider'));
    }

    public function edit(OfferwallProvider $offerwallProvider)
    {
        return view('admin.offerwall-providers.edit', compact('offerwallProvider'));
    }

    public function update(Request $request, OfferwallProvider $offerwallProvider)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'api_url' => 'required|url',
            'api_key' => 'required|string',
            'secret_key' => 'nullable|string',
            'is_active' => 'boolean',
            'reward_percentage' => 'nullable|numeric|min:0|max:100',
            'hold_days' => 'nullable|integer|min:0|max:90',
        ]);

        $offerwallProvider->update($validated);

        return redirect()->route('admin.offerwall-providers.index')
            ->with('success', 'Offerwall provider updated successfully.');
    }

    public function destroy(OfferwallProvider $offerwallProvider)
    {
        $offerwallProvider->delete();

        return redirect()->route('admin.offerwall-providers.index')
            ->with('success', 'Offerwall provider deleted successfully.');
    }
}
