<?php

namespace App\Services;

use App\Models\Trip;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected string $apiKey;
    protected string $modelMain = 'gemini-1.5-flash'; // Correcting from 2.5 skeleton
    protected string $modelLite = 'gemini-1.5-flash';

    public function __construct()
    {
        $this->apiKey = env('GEMINI_API_KEY') ?? 'mock_key';
    }

    /**
     * Generate an itinerary for a trip.
     */
    public function generateItinerary(Trip $trip, array $inputs)
    {
        $duration = ($trip->start_date && $trip->end_date) ? \Carbon\Carbon::parse($trip->start_date)->diffInDays(\Carbon\Carbon::parse($trip->end_date)) : 0;
        $prompt = "Act as a travel expert. Create a day-by-day itinerary for a trip to {$trip->destination}. 
        Trip Name: {$trip->name}. 
        Duration: {$duration} days. 
        Style: " . ($inputs['style'] ?? 'Adventurous') . ". 
        Budget Level: {$trip->currency} {$trip->total_budget}.
        Return ONLY valid JSON in this format: [{\"day_number\": 1, \"theme_title\": \"Arrival\", \"activities\": [{\"time\": \"10:00\", \"title\": \"Check-in\", \"description\": \"...\"}]}]";

        return $this->callGemini($this->modelMain, 'itinerary_suggest', $prompt);
    }

    /**
     * Generate packing suggestions.
     */
    public function suggestPacking(Trip $trip, array $inputs)
    {
        $prompt = "List 10 essential packing items for a trip to {$trip->destination}.
        Trip Type: " . ($inputs['type'] ?? 'General') . ".
        Season: " . ($inputs['season'] ?? 'Current') . ".
        Return ONLY valid JSON in this format: [{\"name\": \"Sunglasses\", \"category\": \"Accessories\"}]";

        return $this->callGemini($this->modelLite, 'packing_suggest', $prompt);
    }

    /**
     * Predict budget risk / forecast.
     */
    public function forecastBudget(Trip $trip, array $expenses)
    {
        $prompt = "Analyze the budget for a trip to {$trip->destination}. 
        Total Budget: {$trip->currency} {$trip->total_budget}. 
        Expenses: " . json_encode($expenses) . ".
        Return ONLY valid JSON: {\"forecasted_total\": 0, \"risk_level\": \"low/medium/high\", \"insight\": \"...\"}";

        return $this->callGemini($this->modelLite, 'budget_forecast', $prompt);
    }

    /**
     * Detect currency from destination and provide an approximate exchange rate.
     */
    public function detectCurrency(string $destination)
    {
        $prompt = "Identify the local currency for the travel destination: '{$destination}'. 
        Also, provide a short note about the approximate exchange rate of this currency relative to 1 USD.
        Return ONLY valid JSON in this format: {\"currency_code\": \"EUR\", \"exchange_rate_note\": \"1 USD is approximately 0.92 EUR\"}";

        return $this->callGemini($this->modelLite, 'currency_detect', $prompt);
    }

    protected function callGemini(string $model, string $feature, string $prompt)
    {
        // Mocking for MVP until real key is provided
        if ($this->apiKey === 'mock_key') {
            Log::info("Mocking AI generation for $feature");
            return [
                'success' => true,
                'data' => $this->getMockData($feature)
            ];
        }

        // Real API call (Fallback/Framework only)
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'contents' => [['parts' => [['text' => $prompt]]]]
                ]);
            
            if ($response->successful()) {
                $result = $response->json();
                $text = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
                // Simple JSON cleaning
                $cleanJson = preg_replace('/```json|```/', '', $text);
                return [
                    'success' => true,
                    'data' => json_decode($cleanJson, true)
                ];
            }
        } catch (\Exception $e) {
            Log::error("AI Error: " . $e->getMessage());
        }

        return ['success' => false, 'message' => 'AI Service Unavailable'];
    }

    protected function getMockData(string $feature)
    {
        switch ($feature) {
            case 'itinerary_suggest':
                return [
                    ['day_number' => 1, 'theme_title' => 'Arrival', 'activities' => [['time' => '14:00', 'title' => 'Settling In', 'description' => 'Unpack and explore the local area.']]],
                    ['day_number' => 2, 'theme_title' => 'Exploration', 'activities' => [['time' => '09:00', 'title' => 'City Tour', 'description' => 'Visit historical landmarks and museums.']]]
                ];
            case 'packing_suggest':
                return [
                    ['name' => 'Universal Adapter', 'category' => 'Electronics'],
                    ['name' => 'First Aid Kit', 'category' => 'Safety'],
                    ['name' => 'Portable Charger', 'category' => 'Electronics'],
                    ['name' => 'Comfortable Walking Shoes', 'category' => 'Clothing'],
                    ['name' => 'Rain Jacket', 'category' => 'Clothing']
                ];
            case 'budget_forecast':
                return [
                    'forecasted_total' => 4500,
                    'risk_level' => 'low',
                    'insight' => 'Your current spending is well within the allocated budget.'
                ];
            case 'currency_detect':
                return [
                    'currency_code' => 'EUR',
                    'exchange_rate_note' => '1 USD is approximately 0.92 EUR'
                ];
            default: return [];
        }
    }
}
