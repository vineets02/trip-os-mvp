<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TripController extends Controller
{
    /**
     * Display a listing of the user's trips.
     */
    public function index()
    {
        $trips = Auth::user()->trips()->orderBy('start_date', 'asc')->get();

        return response()->json([
            'success' => true,
            'data' => $trips
        ]);
    }

    /**
     * Store a newly created trip in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'total_budget' => 'nullable|numeric|min:0',
            'currency' => 'required|string|size:3',
        ]);

        $trip = Trip::create([
            'name' => $request->name,
            'destination' => $request->destination,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_budget' => $request->total_budget,
            'currency' => $request->currency,
            'invite_code' => Str::upper(Str::random(10)),
            'invite_expiry' => now()->addDays(7),
        ]);

        // Attach creator as 'owner'
        $trip->users()->attach(Auth::id(), ['role' => 'owner']);

        return response()->json([
            'success' => true,
            'message' => 'Trip created successfully.',
            'data' => $trip->load('users')
        ], 201);
    }

    /**
     * Display the specified trip.
     */
    public function show(Trip $trip)
    {
        // Check if user belongs to this trip
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this trip.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $trip->load(['users', 'days'])
        ]);
    }

    /**
     * Update the specified trip in storage.
     */
    public function update(Request $request, Trip $trip)
    {
        // Check if user is owner/editor
        $membership = $trip->users()->where('user_id', Auth::id())->first();
        if (!$membership || !in_array($membership->pivot->role, ['owner', 'editor'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update this trip.'
            ], 403);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'destination' => 'sometimes|string|max:255',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'total_budget' => 'nullable|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
        ]);

        $trip->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Trip updated successfully.',
            'data' => $trip
        ]);
    }

    /**
     * Remove the specified trip from storage.
     */
    public function destroy(Trip $trip)
    {
        // Only owner can delete
        $membership = $trip->users()->where('user_id', Auth::id())->first();
        if (!$membership || $membership->pivot->role !== 'owner') {
            return response()->json([
                'success' => false,
                'message' => 'Only the trip owner can delete it.'
            ], 403);
        }

        $trip->delete();

        return response()->json([
            'success' => true,
            'message' => 'Trip deleted successfully.'
        ]);
    }
}
