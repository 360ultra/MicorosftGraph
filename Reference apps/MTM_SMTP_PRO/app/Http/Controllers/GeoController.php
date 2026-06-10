<?php

namespace App\Http\Controllers;

use App\Models\Geo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GeoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $geos = Geo::orderBy('name')->paginate(15);
        
        return view('geos.index', compact('geos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('geos.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:geos',
            'country_code' => 'required|string|max:3|unique:geos',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }
        
        Geo::create([
            'name' => $request->name,
            'country_code' => strtoupper($request->country_code),
            'description' => $request->description,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('geos.index')
            ->with('success', 'Geo location created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Geo $geo)
    {
        $emailLists = $geo->emailLists()->paginate(10);
        
        return view('geos.show', compact('geo', 'emailLists'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Geo $geo)
    {
        return view('geos.edit', compact('geo'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Geo $geo)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:geos,name,' . $geo->id,
            'country_code' => 'required|string|max:3|unique:geos,country_code,' . $geo->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $geo->update([
            'name' => $request->name,
            'country_code' => strtoupper($request->country_code),
            'description' => $request->description,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('geos.index')
            ->with('success', 'Geo location updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Geo $geo)
    {
        // Check if Geo is used in any email lists
        if ($geo->emailLists()->count() > 0) {
            return back()->with('error', 'Cannot delete Geo location. It is being used by email lists.');
        }

        $geo->delete();

        return redirect()->route('geos.index')
            ->with('success', 'Geo location deleted successfully!');
    }

    /**
     * Toggle Geo status
     */
    public function toggleStatus(Geo $geo)
    {
        $geo->update(['is_active' => !$geo->is_active]);
        
        $status = $geo->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "Geo location {$status} successfully!");
    }
} 