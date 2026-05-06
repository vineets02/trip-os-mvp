<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Controller;
use App\Services\OpenAIService;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    protected $ai;

    public function __construct(OpenAIService $ai)
    {
        $this->ai = $ai;
    }

    /**
     * Detect currency from destination text using AI.
     */
    public function detectCurrency(Request $request)
    {
        $request->validate([
            'destination' => 'required|string|max:255',
        ]);

        $prompt = "Identify the local currency for the travel destination: '{$request->destination}'. 
        Also, provide a short note about the approximate exchange rate of this currency relative to 1 USD.
        Return ONLY valid JSON in this format: {\"currency_code\": \"EUR\", \"exchange_rate_note\": \"1 USD is approximately 0.92 EUR\"}";

        $systemPrompt = "You are a helpful travel assistant. You only respond in JSON format.";

        try {
            $result = $this->ai->promptForJson($prompt, $systemPrompt, null, 'currency_detect');
            return response()->json([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'AI Service Unavailable',
                'error' => $e->getMessage()
            ]);
        }
    }
}
