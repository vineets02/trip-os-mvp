<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChecklistItem;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChecklistController extends Controller
{
    /**
     * Display a listing of the trip's checklist items.
     */
    public function index(Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $items = $trip->checklistItems()
            ->with(['category', 'creator', 'assignedUser'])
            ->orderBy('is_checked', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    /**
     * Store a newly created checklist item.
     */
    public function store(Request $request, Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'share_settings' => 'required|in:shared,personal',
            'category_id' => 'nullable|exists:categories,id',
            'assigned_user_id' => 'nullable|exists:users,id',
        ]);

        $item = $trip->checklistItems()->create([
            'name' => $request->name,
            'share_settings' => $request->share_settings,
            'category_id' => $request->category_id,
            'assigned_user_id' => $request->assigned_user_id,
            'created_by_user_id' => Auth::id(),
            'is_checked' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Item added to checklist.',
            'data' => $item->load(['category', 'creator'])
        ], 201);
    }

    /**
     * Update the checklist item status or details.
     */
    public function update(Request $request, ChecklistItem $item)
    {
        if (!$item->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'status' => 'sometimes|in:pending,completed', // Maps to is_checked internally
            'is_checked' => 'sometimes|boolean',
            'share_settings' => 'sometimes|in:shared,personal',
        ]);

        $data = $request->only(['name', 'share_settings', 'is_checked']);
        
        if ($request->has('status')) {
            $data['is_checked'] = $request->status === 'completed';
        }

        $item->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Checklist item updated.',
            'data' => $item->load(['category', 'creator'])
        ]);
    }

    /**
     * Remove the checklist item.
     */
    public function destroy(ChecklistItem $item)
    {
        if (!$item->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item removed from checklist.'
        ]);
    }
}
