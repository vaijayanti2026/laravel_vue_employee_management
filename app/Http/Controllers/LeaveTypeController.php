<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use Illuminate\Http\Request;

class LeaveTypeController extends Controller
{
    /**
     * List all leave types.
     */
    public function index()
    {
        $types = LeaveType::latest()->get();
        return response()->json($types, 200);
    }

    /**
     * Store new leave type.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'code'          => 'required|string|max:50|unique:leave_types,code',
            'days_per_year' => 'required|integer|min:0',
            'status'        => 'required|in:active,inactive',
        ]);

        $type = LeaveType::create($validated);
        return response()->json($type, 201);
    }

    /**
     * Update leave type.
     */
    public function update(Request $request, $id)
    {
        $type = LeaveType::find($id);
        if (!$type) {
            return response()->json(['message' => 'Leave type not found.'], 404);
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'code'          => 'required|string|max:50|unique:leave_types,code,' . $type->leave_type_id . ',leave_type_id',
            'days_per_year' => 'required|integer|min:0',
            'status'        => 'required|in:active,inactive',
        ]);

        $type->update($validated);
        return response()->json($type, 200);
    }

    /**
     * Delete leave type.
     */
    public function destroy($id)
    {
        $type = LeaveType::find($id);
        if (!$type) {
            return response()->json(['message' => 'Leave type not found.'], 404);
        }
        $type->delete();
        return response()->json(['message' => 'Leave type deleted successfully.'], 200);
    }
}
