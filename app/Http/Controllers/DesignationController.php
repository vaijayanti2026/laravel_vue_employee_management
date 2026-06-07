<?php

namespace App\Http\Controllers;

use App\Models\Designation;
use Illuminate\Http\Request;

class DesignationController extends Controller
{
    /**
     * Display a listing of designations.
     */
    public function index(Request $request)
    {
        $query = Designation::with('department')->withCount('employees');

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $designations = $query->latest()->get();
        return response()->json($designations, 200);
    }

    /**
     * Store a newly created designation.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'department_id' => 'required|exists:departments,department_id',
            'description'   => 'nullable|string',
            'status'        => 'required|in:active,inactive',
        ]);

        $designation = Designation::create($validated);
        $designation->load('department');
        return response()->json($designation, 201);
    }

    /**
     * Display the specified designation.
     */
    public function show(Designation $designation)
    {
        $designation->load('department', 'employees');
        return response()->json($designation, 200);
    }

    /**
     * Update the specified designation.
     */
    public function update(Request $request, Designation $designation)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'department_id' => 'required|exists:departments,department_id',
            'description'   => 'nullable|string',
            'status'        => 'required|in:active,inactive',
        ]);

        $designation->update($validated);
        $designation->load('department');
        return response()->json($designation, 200);
    }

    /**
     * Remove the specified designation.
     */
    public function destroy(Designation $designation)
    {
        $designation->delete();
        return response()->json(['message' => 'Designation deleted successfully.'], 200);
    }
}
