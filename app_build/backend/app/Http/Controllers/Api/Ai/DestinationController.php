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
        Return ONLY valid JSON in this format: {\"currency_code\": \"EUR\"}";

        $systemPrompt = "You are a helpful travel assistant. You only respond in JSON format.";

        try {
            $result = $this->ai->promptForJson($prompt, $systemPrompt, null, 'currency_detect');
            
            $currencyCode = $result['currency_code'] ?? 'USD';
            $exchangeRateNote = '';

            // Fetch real-time exchange rate
            if ($currencyCode !== 'USD') {
                try {
                    $rateResponse = \Illuminate\Support\Facades\Http::timeout(5)->get('https://api.exchangerate-api.com/v4/latest/USD');
                    if ($rateResponse->successful()) {
                        $rates = $rateResponse->json('rates');
                        if (isset($rates[$currencyCode])) {
                            $liveRate = number_format($rates[$currencyCode], 2);
                            $exchangeRateNote = "1 USD is approximately {$liveRate} {$currencyCode} (Live Rate)";
                        }
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::warning("Could not fetch live rate for $currencyCode: " . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'currency_code' => $currencyCode,
                    'exchange_rate_note' => $exchangeRateNote
                ]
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
