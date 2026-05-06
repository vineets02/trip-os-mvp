<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\Booking;
use App\Services\OpenAIService;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CrisisGuardianController extends Controller
{
    /**
     * POST /api/v1/trips/{trip}/ai/crisis/simulate
     * 
     * Simulates a travel crisis (e.g., flight delay, severe weather)
     * and uses AI to generate an actionable recovery plan.
     */
    public function simulate(Request $request, Trip $trip, OpenAIService $openAI)
    {
        // 1. Authorization
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'crisis_type' => 'nullable|string|in:flight_delay,weather,lost_luggage,medical',
        ]);

        $crisisType = $validated['crisis_type'] ?? 'flight_delay';
        
        // 2. Gather Trip Context
        $members = $trip->users()->pluck('name')->implode(', ');
        $destination = $trip->destination;
        
        // Try to find a flight booking to make it realistic
        $flight = $trip->bookings()->where('type', 'like', '%flight%')->first();
        $crisisContext = "";
        
        if ($crisisType === 'flight_delay') {
            $flightDetails = $flight ? ($flight->provider_name . ' (' . ($flight->reference_number ?? 'unknown') . ')') : 'Your upcoming flight';
            $crisisContext = "$flightDetails has been unexpectedly delayed by 4.5 hours due to ATC issues.";
        } else if ($crisisType === 'weather') {
            $crisisContext = "A severe storm warning has just been issued for $destination for the next 48 hours.";
        } else if ($crisisType === 'lost_luggage') {
            $crisisContext = "Your luggage did not arrive at $destination. The airline says it might take 24-48 hours to locate.";
        } else {
            $crisisContext = "A minor medical situation requires rearranging today's physically demanding activities.";
        }

        // 3. AI Prompting
        $systemText = <<<TEXT
You are Trip OS's "Crisis Guardian", an elite AI travel assistant designed to manage realtime travel emergencies.
A crisis has occurred for a group trip. Read the context and provide an immediate, calming, and actionable recovery plan.

Return your response ONLY as valid JSON matching this schema exactly:
{
  "alert_headline": "string (e.g. 'Flight Delayed: CX880')",
  "severity": "high|medium|low",
  "summary": "string (short reassuring summary of the situation)",
  "recovery_plan": [
    {
      "step": 1,
      "title": "string (e.g. 'Lounge Access')",
      "description": "string (actionable advice)"
    }
  ],
  "suggested_actions": ["List of short button names, e.g. 'View Lounges', 'Notify Hotel']
}
TEXT;

        $userPrompt = "Trip Destination: $destination\nGroup Members: $members\nCRISIS: $crisisContext";

        try {
            $data = $openAI->promptForJson($userPrompt, $systemText);
            
            // 4. Log to Shared Feed immediately so all users see it
            ActivityLogService::log(
                $trip->id,
                'crisis.alert',
                "🚨 CRISIS GUARDIAN: " . $data['alert_headline'],
                [
                    'severity' => $data['severity'],
                    'summary' => $data['summary'],
                    'recovery_plan' => $data['recovery_plan']
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Crisis simulated and recovery plan generated.',
                'data' => $data
            ]);

        } catch (\Throwable $e) {
            Log::error('Crisis Guardian simulation failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to reach Crisis Guardian AI.',
            ], 500);
        }
    }
}
