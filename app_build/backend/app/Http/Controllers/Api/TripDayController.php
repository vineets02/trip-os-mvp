<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\TripDay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TripDayController extends Controller
{
    /**
     * Display a listing of the trip days with nested activities.
     */
    public function index(Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $days = $trip->days()
            ->with(['itineraryItems' => function($q) {
                $q->orderBy('sort_order')->orderBy('time');
            }])
            ->orderBy('day_number', 'asc')
            ->get()
            ->map(function ($day) {
                $arr = $day->toArray();
                // Normalize: expose as `activities` in addition to `itinerary_items`
                $arr['activities'] = $arr['itinerary_items'] ?? [];
                return $arr;
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $days
        ]);
    }

    /**
     * Store a newly created trip day.
     */
    public function store(Request $request, Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'date' => 'required|date',
            'day_number' => 'required|integer|min:1',
            'theme_title' => 'nullable|string|max:255',
        ]);

        $day = $trip->days()->updateOrCreate(
            ['day_number' => $request->day_number],
            ['date' => $request->date, 'theme_title' => $request->theme_title]
        );

        $dayArr = $day->load('itineraryItems')->toArray();
        $dayArr['activities'] = $dayArr['itinerary_items'] ?? [];

        return response()->json([
            'success' => true,
            'message' => 'Trip day added.',
            'data' => $dayArr
        ], 201);
    }

    /**
     * Update the trip day.
     */
    public function update(Request $request, TripDay $day)
    {
        if (!$day->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'date' => 'sometimes|date',
            'day_number' => 'sometimes|integer|min:1',
            'theme_title' => 'nullable|string|max:255',
        ]);

        $day->update($request->only(['date', 'day_number', 'theme_title']));

        $dayArr = $day->load('itineraryItems')->toArray();
        $dayArr['activities'] = $dayArr['itinerary_items'] ?? [];

        return response()->json([
            'success' => true,
            'message' => 'Trip day updated.',
            'data' => $dayArr
        ]);
    }

    /**
     * Remove the trip day and all nested activities.
     */
    public function destroy(TripDay $day)
    {
        if (!$day->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $day->itineraryItems()->delete();
        $day->delete();

        return response()->json([
            'success' => true,
            'message' => 'Trip day removed.'
        ]);
    }
}
