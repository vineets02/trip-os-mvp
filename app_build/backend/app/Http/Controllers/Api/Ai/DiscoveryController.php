<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\OpenAIService;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    public function suggest(Request $request, Trip $trip)
    {
        // Check access
        if (!$trip->users()->where('user_id', auth()->id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $openai = new OpenAIService();
        
        $prompt = "You are a travel expert. Suggest travel seeds for a trip to {$trip->destination} for {$trip->days_count} days with a total budget of {$trip->total_budget} {$trip->currency}.
        Return a JSON object with:
        1. 'hotels': Array of 3 objects with {name, price_estimate, reason_to_stay, style (Economy/Boutique/Luxury)}
        2. 'places': Array of 6 objects with {name, type (Attraction/Dining/Nightlife), description, top_tip}
        3. 'flights': Array of 2 suggested flight routes if applicable (from major city to {$trip->destination}), else empty array.
        Be specific to {$trip->destination}. Ensure JSON is valid and only return JSON.";

        $response = $openai->promptForJson($prompt, "You are a premium travel concierge. Provide high-quality, relevant suggestions.");

        return response()->json([
            'success' => true,
            'data' => $response
        ]);
    }
}
