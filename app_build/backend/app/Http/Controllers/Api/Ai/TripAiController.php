<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\OpenAIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TripAiController extends Controller
{
    protected function ensureTripAccess(Request $request, Trip $trip): void
    {
        $hasAccess = $trip->users()
            ->where('user_id', $request->user()->id)
            ->exists();

        abort_unless($hasAccess, 403, 'You do not have access to this trip.');
    }

    public function itinerarySuggest(Request $request, Trip $trip, OpenAIService $openAI)
    {
        $this->ensureTripAccess($request, $trip);

        $validated = $request->validate([
            'preferences' => ['nullable', 'string'],
            'trip_type' => ['nullable', 'string', 'max:255'],
            'budget_note' => ['nullable', 'string'],
            'seeds' => ['nullable', 'array'],
        ]);

        $seedsText = "";
        if (isset($validated['seeds'])) {
            $seeds = $validated['seeds'];
            if (!empty($seeds['hotel'])) {
                $seedsText .= " | REQUIRED ACCOMMODATION: The user is staying at " . $seeds['hotel']['name'] . ". Use this as the base for all daily activities.";
            }
            if (!empty($seeds['places'])) {
                $placesList = collect($seeds['places'])->pluck('name')->implode(', ');
                $seedsText .= " | REQUIRED ATTRACTIONS: The user MUST visit: " . $placesList . ".";
            }
        }

        $system = "Travel planner. Return ONLY valid JSON.
Schema: { 'days': [ { 'day_number': int, 'theme_title': string, 'activities': [ { 'title': string, 'description': string, 'time': 'HH:MM', 'location_name': string, 'map_link': string } ] } ] }
No markdown. No preamble.";

        $userPrompt = sprintf(
            "Create a trip itinerary for destination: %s. Trip name: %s. Start date: %s. End date: %s. Trip type: %s. Budget note: %s. Preferences: %s. %s",
            $trip->destination,
            $trip->name,
            $trip->start_date,
            $trip->end_date,
            $validated['trip_type'] ?? 'general',
            $validated['budget_note'] ?? 'not provided',
            $validated['preferences'] ?? 'not provided',
            $seedsText
        );

        try {
            $data = $openAI->promptForJson($userPrompt, $system, $trip->id, 'itinerary');

            return response()->json([
                'success' => true,
                'message' => 'AI itinerary generated successfully.',
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('AI itinerary generation failed', [
                'trip_id' => $trip->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI itinerary generation failed.',
                'data' => [
                    'days' => [],
                ],
            ], 422);
        }
    }

    public function packingSuggest(Request $request, Trip $trip, OpenAIService $openAI)
    {
        $this->ensureTripAccess($request, $trip);

        $validated = $request->validate([
            'season' => ['nullable', 'string', 'max:255'],
            'preferences' => ['nullable', 'string'],
        ]);

        $system = "Packing assistant. Return ONLY valid JSON.
Schema: { 'items': [ { 'name': string, 'category': string, 'reason': string } ] }
No markdown. No preamble.";

        $userPrompt = sprintf(
            "Create a packing list for destination: %s. Trip name: %s. Start date: %s. End date: %s. Season: %s. Preferences: %s.",
            $trip->destination,
            $trip->name,
            $trip->start_date,
            $trip->end_date,
            $validated['season'] ?? 'not provided',
            $validated['preferences'] ?? 'not provided'
        );

        try {
            $data = $openAI->promptForJson($userPrompt, $system, $trip->id, 'packing');

            return response()->json([
                'success' => true,
                'message' => 'AI packing suggestions generated successfully.',
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('AI packing generation failed', [
                'trip_id' => $trip->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI packing generation failed.',
                'data' => [
                    'items' => [],
                ],
            ], 422);
        }
    }

    public function budgetForecast(Request $request, Trip $trip, OpenAIService $openAI)
    {
        $this->ensureTripAccess($request, $trip);

        $validated = $request->validate([
            'spent_total' => ['nullable', 'numeric'],
            'planned_total' => ['nullable', 'numeric'],
            'currency' => ['nullable', 'string', 'max:10'],
        ]);

        $trip->load('expenses');
        $actualSpentTotal = $trip->expenses->sum(function ($exp) {
            return $exp->converted_amount ?? $exp->amount;
        });

        // Use frontend spent_total if provided, else use $actualSpentTotal
        $spentTotal = $validated['spent_total'] ?? $actualSpentTotal;

        $system = "Budget analyst. Return ONLY valid JSON.
Schema: { 'risk_level': 'low|medium|high', 'summary': string, 'recommendations': [string] }
No markdown. No preamble.";

        $userPrompt = sprintf(
            "Trip destination: %s. Trip name: %s. Trip budget: %s %s. Current spent total: %s. Planned total: %s. Provide budget risk analysis.",
            $trip->destination,
            $trip->name,
            $trip->currency ?? ($validated['currency'] ?? 'USD'),
            $trip->total_budget ?? 0,
            $spentTotal,
            $validated['planned_total'] ?? 0
        );

        try {
            $data = $openAI->promptForJson($userPrompt, $system, $trip->id, 'budget_forecast');

            return response()->json([
                'success' => true,
                'message' => 'AI budget forecast generated successfully.',
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('AI budget forecast failed', [
                'trip_id' => $trip->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI budget forecast failed.',
                'data' => [
                    'risk_level' => 'medium',
                    'summary' => 'Could not generate AI forecast.',
                    'recommendations' => [],
                ],
            ], 422);
        }
    }

    public function flightSuggest(Request $request, Trip $trip, OpenAIService $openAI)
    {
        $this->ensureTripAccess($request, $trip);

        $validated = $request->validate([
            'source' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'date' => ['required', 'string'],
        ]);

        $system = <<<TEXT
You are a flight search engine like Skyscanner.
Generate 4-5 highly realistic commercial flights for the given route. Use real airline names that fly this route.
Return ONLY valid JSON.
Schema:
{
  "flights": [
    {
      "id": "string",
      "airline": "string",
      "flightNumber": "string",
      "departureTime": "HH:MM",
      "arrivalTime": "HH:MM",
      "priceNum": "number (integer, realistic local price)",
      "price": "string (formatted with currency symbol)",
      "duration": "number (integer total minutes)"
    }
  ]
}
Do not include markdown fences.
Do not include explanation outside JSON.
TEXT;

        $userPrompt = sprintf(
            "Search Flights. Source: %s. Destination: %s. Date: %s. Currency preference: INR or USD based on route.",
            $validated['source'],
            $validated['destination'],
            $validated['date']
        );

        try {
            $data = $openAI->promptForJson($userPrompt, $system, $trip->id, 'flight_search');

            // Give random IDs if AI fails to provide unique ones
            if (isset($data['flights']) && is_array($data['flights'])) {
                foreach ($data['flights'] as $key => $flight) {
                    $data['flights'][$key]['id'] = 'ai_fl_' . uniqid() . '_' . $key;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Flights fetched successfully.',
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            Log::error('AI flight search failed', [
                'trip_id' => $trip->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'AI flight search failed.',
                'data' => [
                    'flights' => [],
                ],
            ], 422);
        }
    }
}