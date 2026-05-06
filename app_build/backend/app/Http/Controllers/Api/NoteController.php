<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Note;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoteController extends Controller
{
    /**
     * Display a listing of the trip's notes.
     */
    public function index(Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $notes = $trip->notes()
            ->with('creator')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $notes
        ]);
    }

    /**
     * Store a newly created note.
     */
    public function store(Request $request, Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'share_settings' => 'nullable|in:shared,personal',
        ]);

        $note = $trip->notes()->create([
            'title' => $request->input('title'),
            'content' => $request->input('content'),
            'share_settings' => $request->input('share_settings') ?? 'shared',
            'created_by_user_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Note saved successfully.',
            'data' => $note->load('creator')
        ], 201);
    }

    /**
     * Update the note.
     */
    public function update(Request $request, Note $note)
    {
        $trip = $note->trip;
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'share_settings' => 'sometimes|in:shared,personal',
        ]);

        $note->update($request->only(['title', 'content', 'share_settings']));

        return response()->json([
            'success' => true,
            'message' => 'Note updated successfully.',
            'data' => $note->load('creator')
        ]);
    }

    /**
     * Remove the note.
     */
    public function destroy(Note $note)
    {
        $trip = $note->trip;
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $note->delete();

        return response()->json([
            'success' => true,
            'message' => 'Note removed successfully.'
        ]);
    }
}
