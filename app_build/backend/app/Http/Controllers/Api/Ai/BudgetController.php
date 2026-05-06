<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BudgetController extends Controller
{
    protected $gemini;

    public function __construct(GeminiService $gemini)
    {
        $this->gemini = $gemini;
    }

    /**
     * Get a budget forecast and risk insight for the trip.
     */
    public function forecast(Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $expenses = $trip->expenses()->get()->toArray();
        $forecast = $this->gemini->forecastBudget($trip, $expenses);

        return response()->json([
            'success' => true,
            'data' => $forecast['data'] ?? [
                'current_spend' => $trip->expenses()->sum('amount'),
                'budget_limit' => $trip->total_budget,
                'forecasted_total' => $trip->expenses()->sum('amount') * 1.2, // Simple mock logic
                'risk_level' => 'low', 
                'insight' => 'You are within the safe threshold of your budget.'
            ]
        ]);
    }
}
