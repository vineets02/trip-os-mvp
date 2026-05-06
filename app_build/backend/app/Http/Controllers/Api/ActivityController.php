<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ItineraryItem;
use App\Models\TripDay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityController extends Controller
{
    /**
     * Store a newly created activity for a trip day.
     */
    public function store(Request $request, TripDay $day)
    {
        if (!$day->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'time' => 'nullable',
            'location_name' => 'nullable|string|max:255',
            'map_link' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $activity = $day->activities()->create([
            'title' => $request->title,
            'description' => $request->description,
            'time' => $request->time,
            'location_name' => $request->location_name,
            'map_link' => $request->map_link,
            'sort_order' => $request->sort_order ?? 0,
            'created_by_user_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Activity added to journey.',
            'data' => $activity
        ], 201);
    }

    /**
     * Update the activity.
     */
    public function update(Request $request, ItineraryItem $activity)
    {
        if (!$activity->day->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'time' => 'nullable',
            'location_name' => 'nullable|string|max:255',
            'map_link' => 'nullable|string|max:500',
            'sort_order' => 'sometimes|integer|min:0',
        ]);

        $activity->update($request->only(['title', 'description', 'time', 'location_name', 'map_link', 'sort_order']));

        return response()->json([
            'success' => true,
            'message' => 'Activity updated.',
            'data' => $activity
        ]);
    }

    /**
     * Remove the activity.
     */
    public function destroy(ItineraryItem $activity)
    {
        if (!$activity->day->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $activity->delete();

        return response()->json([
            'success' => true,
            'message' => 'Activity removed.'
        ]);
    }
}
