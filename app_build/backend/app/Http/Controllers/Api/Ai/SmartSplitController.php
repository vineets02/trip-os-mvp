<?php

namespace App\Http\Controllers\Api\Ai;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Trip;
use App\Services\ActivityLogService;
use App\Services\OpenAIService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SmartSplitController extends Controller
{
    protected function ensureAccess(Trip $trip): void
    {
        abort_unless(
            $trip->users()->where('user_id', Auth::id())->exists(),
            403,
            'You do not have access to this trip.'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 1. AI PARSE — Turn raw receipt text into structured line items
    //    POST /api/v1/trips/{trip}/ai/split/parse
    // ─────────────────────────────────────────────────────────────────────────
    public function parse(Request $request, Trip $trip, OpenAIService $openAI)
    {
        $this->ensureAccess($trip);

        $validated = $request->validate([
            'receipt_text' => ['nullable', 'string', 'max:3000'],
            'image_base64' => ['nullable', 'string'],
            'currency'     => ['nullable', 'string', 'max:3'],
        ]);
        
        if (empty($validated['receipt_text']) && empty($validated['image_base64'])) {
            return response()->json(['success' => false, 'message' => 'Please provide either receipt text or an image.'], 422);
        }

        // Fetch current trip members for AI context
        $members = $trip->users()->get()->map(fn($u) => [
            'id'   => $u->id,
            'name' => $u->name,
        ])->values()->toArray();

        $memberNames = collect($members)->pluck('name')->join(', ');
        $currency    = $validated['currency'] ?? $trip->currency ?? 'USD';

        $system = <<<TEXT
You are a smart receipt parser and bill-splitter assistant.
Parse the given receipt text. Extract ALL line items with their individual prices.
Then, suggest which trip member(s) should pay for each item based on context clues (if any).
If no context, default to splitting equally among all members.

Return ONLY valid JSON in this schema:
{
  "merchant": "string (restaurant/shop name if visible)",
  "subtotal": number,
  "tax": number,
  "total": number,
  "currency": "string",
  "items": [
    {
      "name": "string",
      "price": number,
      "quantity": 1,
      "suggested_assignees": ["member name or 'all'"],
      "category": "Food|Drinks|Transport|Shopping|Entertainment|Other"
    }
  ]
}
Do not include markdown fences.
Do not include any explanation outside the JSON.
TEXT;

        $userPrompt = sprintf(
            "Receipt text / Input:\n\n%s\n\nTrip members in this group: %s\nDefault currency: %s",
            $validated['receipt_text'] ?? 'See attached image',
            $memberNames ?: 'Unknown',
            $currency
        );

        try {
            if (!empty($validated['image_base64'])) {
                $data = $openAI->promptVisionForJson($userPrompt, $system, $validated['image_base64'], $trip->id, 'smart_split');
            } else {
                $data = $openAI->promptForJson($userPrompt, $system, $trip->id, 'smart_split');
            }

            return response()->json([
                'success' => true,
                'message' => 'Receipt parsed successfully.',
                'data'    => [
                    'parsed'   => $data,
                    'members'  => $members,
                    'currency' => $currency,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('SmartSplit parse failed', ['trip_id' => $trip->id, 'error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'AI could not parse the receipt. Please check the text and try again.',
            ], 422);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 2. SAVE SPLIT — Saves the confirmed split as expenses + split records
    //    POST /api/v1/trips/{trip}/ai/split/save
    // ─────────────────────────────────────────────────────────────────────────
    public function save(Request $request, Trip $trip)
    {
        $this->ensureAccess($trip);

        $validated = $request->validate([
            'description'        => ['required', 'string', 'max:255'],
            'total_amount'       => ['required', 'numeric', 'min:0.01'],
            'currency'           => ['required', 'string', 'size:3'],
            'date'               => ['required', 'date'],
            'paid_by_user_id'    => ['required', 'integer'],
            'splits'             => ['required', 'array', 'min:1'],
            'splits.*.user_id'   => ['required', 'integer'],
            'splits.*.amount'    => ['required', 'numeric', 'min:0.01'],
        ]);

        // Confirm paid_by is a trip member
        $paidByUserId = $validated['paid_by_user_id'];
        abort_unless(
            $trip->users()->where('user_id', $paidByUserId)->exists(),
            422,
            'The "paid by" user must be a trip member.'
        );

        DB::beginTransaction();
        try {
            // Create the parent expense
            $expense = $trip->expenses()->create([
                'amount'             => $validated['total_amount'],
                'currency'           => $validated['currency'],
                'description'        => $validated['description'],
                'date'               => $validated['date'],
                'converted_amount'   => $validated['total_amount'],
                'trip_currency'      => $trip->currency ?? $validated['currency'],
                'exchange_rate'      => 1.0,
                'exchange_rate_date' => now(),
                'created_by_user_id' => Auth::id(),
                'payment_method'     => 'Smart Split',
            ]);

            // Create split records per member
            foreach ($validated['splits'] as $split) {
                ExpenseSplit::create([
                    'expense_id'       => $expense->id,
                    'user_id'          => $split['user_id'],
                    'paid_by_user_id'  => $paidByUserId,
                    'share_amount'     => $split['amount'],
                    'is_settled'       => ($split['user_id'] === $paidByUserId), // payer is auto-settled
                ]);
            }

            DB::commit();

            // Log to activity feed
            ActivityLogService::splitCreated(
                $trip->id,
                $validated['description'],
                (float) $validated['total_amount'],
                $validated['currency'],
                count($validated['splits'])
            );

            return response()->json([
                'success' => true,
                'message' => 'Split saved! Everyone knows what they owe.',
                'data'    => $expense->load('splits.user', 'splits.paidBy'),
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('SmartSplit save failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to save the split. Please try again.',
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 3. BALANCES — Show who owes who across ALL splits in the trip
    //    GET /api/v1/trips/{trip}/ai/split/balances
    // ─────────────────────────────────────────────────────────────────────────
    public function balances(Trip $trip)
    {
        $this->ensureAccess($trip);

        // Get all unsettled splits for this trip's expenses
        $splits = ExpenseSplit::whereHas('expense', fn($q) => $q->where('trip_id', $trip->id))
            ->where('is_settled', false)
            ->with(['user:id,name', 'paidBy:id,name'])
            ->get();

        // Net balances: positive = you are owed, negative = you owe
        $netBalances = [];

        foreach ($splits as $split) {
            $owerId  = $split->user_id;
            $payerId = $split->paid_by_user_id;

            if ($owerId === $payerId) continue; // Payer's own share

            $amount = (float) $split->share_amount;
            $key    = "{$owerId}-{$payerId}";
            $revKey = "{$payerId}-{$owerId}";

            if (isset($netBalances[$revKey])) {
                $netBalances[$revKey]['amount'] -= $amount;
                if ($netBalances[$revKey]['amount'] < 0) {
                    // Flip direction
                    $netBalances[$key] = [
                        'from'      => $split->user->name,
                        'from_id'   => $owerId,
                        'to'        => $split->paidBy->name,
                        'to_id'     => $payerId,
                        'amount'    => abs($netBalances[$revKey]['amount']),
                        'currency'  => $trip->currency,
                    ];
                    unset($netBalances[$revKey]);
                }
            } else {
                if (!isset($netBalances[$key])) {
                    $netBalances[$key] = [
                        'from'     => $split->user->name,
                        'from_id'  => $owerId,
                        'to'       => $split->paidBy->name,
                        'to_id'    => $payerId,
                        'amount'   => 0,
                        'currency' => $trip->currency,
                    ];
                }
                $netBalances[$key]['amount'] += $amount;
            }
        }

        // Filter out zero-amount entries
        $final = array_values(array_filter($netBalances, fn($b) => $b['amount'] > 0.005));

        return response()->json([
            'success' => true,
            'data'    => [
                'balances' => $final,
                'currency' => $trip->currency,
            ],
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // 4. SETTLE — Mark a specific split as settled
    //    POST /api/v1/splits/{split}/settle
    // ─────────────────────────────────────────────────────────────────────────
    public function settle(Request $request, ExpenseSplit $split)
    {
        // Only payer or the person who owes can settle
        $userId = Auth::id();
        abort_unless(
            in_array($userId, [$split->user_id, $split->paid_by_user_id]),
            403,
            'You cannot settle this split.'
        );

        $split->update([
            'is_settled' => true,
            'settled_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Split settled! ✅',
        ]);
    }
}
