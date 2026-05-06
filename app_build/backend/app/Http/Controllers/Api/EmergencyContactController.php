<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmergencyContact;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmergencyContactController extends Controller
{
    /**
     * Display a listing of the trip's emergency contacts.
     */
    public function index(Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $contacts = $trip->emergencyContacts()
            ->orderBy('name', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $contacts
        ]);
    }

    /**
     * Store a newly created emergency contact.
     */
    public function store(Request $request, Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'notes' => 'nullable|string',
        ]);

        $contact = $trip->emergencyContacts()->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Emergency contact added successfully.',
            'data' => $contact
        ], 201);
    }

    /**
     * Update the emergency contact.
     */
    public function update(Request $request, EmergencyContact $contact)
    {
        if (!$contact->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'relationship' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'notes' => 'nullable|string',
        ]);

        $contact->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Emergency contact updated successfully.',
            'data' => $contact
        ]);
    }

    /**
     * Remove the emergency contact.
     */
    public function destroy(EmergencyContact $contact)
    {
        if (!$contact->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $contact->delete();

        return response()->json([
            'success' => true,
            'message' => 'Emergency contact removed successfully.'
        ]);
    }
}
