<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PackingController extends Controller
{
    protected $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    /**
     * Generate destination-aware packing suggestions.
     */
    public function suggest(Trip $trip, Request $request)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $suggestions = $this->gemini->suggestPacking($trip, $request->all());

        return response()->json($suggestions);
    }
}
