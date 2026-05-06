<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Trip;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    /**
     * Display a listing of the trip's expenses.
     */
    public function index(Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $expenses = $trip->expenses()
            ->with(['category', 'creator'])
            ->orderBy('date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $expenses
        ]);
    }

    /**
     * Store a newly created expense.
     */
    public function store(Request $request, Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'description' => 'required|string|max:255',
            'date' => 'required|date',
            'category_id' => 'nullable|exists:categories,id',
            'payment_method' => 'nullable|string|max:255',
        ]);

        $exchangeRate = 1.0;
        $convertedAmount = $request->amount;
        $tripCurrency = $trip->currency ?: 'USD';

        if ($request->currency && $request->currency !== $tripCurrency) {
            // Mock exchange rate provider
            $exchangeRate = $this->getMockExchangeRate($request->currency, $tripCurrency);
            $convertedAmount = $request->amount * $exchangeRate;
        }

        $expense = $trip->expenses()->create([
            'amount' => $request->amount,
            'currency' => $request->currency,
            'description' => $request->description,
            'date' => $request->date,
            'category_id' => $request->category_id,
            'payment_method' => $request->payment_method,
            'converted_amount' => $convertedAmount,
            'trip_currency' => $tripCurrency,
            'exchange_rate' => $exchangeRate,
            'exchange_rate_date' => now(),
            'created_by_user_id' => Auth::id(),
        ]);


        // Log to activity feed
        ActivityLogService::expenseCreated(
            $trip->id,
            $request->description,
            (float) $request->amount,
            $request->currency ?? $tripCurrency
        );

        return response()->json([
            'success' => true,
            'message' => 'Expense recorded successfully.',
            'data' => $expense->load(['category', 'creator'])
        ], 201);
    }


    /**
     * Update the expense.
     */
    public function update(Request $request, Expense $expense)
    {
        if (!$expense->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'amount' => 'sometimes|numeric|min:0',
            'currency' => 'sometimes|string|size:3',
            'description' => 'sometimes|string|max:255',
            'date' => 'sometimes|date',
            'category_id' => 'nullable|exists:categories,id',
            'payment_method' => 'nullable|string|max:255',
        ]);

        $data = $request->all();
        $tripCurrency = $expense->trip->currency ?: 'USD';
        
        if ($request->has('amount') || $request->has('currency')) {
            $amount = $request->amount ?? $expense->amount;
            $currency = $request->currency ?? $expense->currency;
            
            if ($currency !== $tripCurrency) {
                $exchangeRate = $this->getMockExchangeRate($currency, $tripCurrency);
                $data['converted_amount'] = $amount * $exchangeRate;
                $data['trip_currency'] = $tripCurrency;
                $data['exchange_rate'] = $exchangeRate;
                $data['exchange_rate_date'] = now();
            } else {
                $data['converted_amount'] = $amount;
                $data['trip_currency'] = $tripCurrency;
                $data['exchange_rate'] = 1.0;
                $data['exchange_rate_date'] = now();
            }
        }

        $expense->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Expense updated successfully.',
            'data' => $expense->load(['category', 'creator'])
        ]);
    }

    private function getMockExchangeRate($from, $to)
    {
        $rates = [
            'USD' => 1.0,
            'EUR' => 0.92,
            'GBP' => 0.79,
            'JPY' => 150.5,
            'AUD' => 1.53,
            'CAD' => 1.36,
            'INR' => 83.2,
        ];

        $fromRate = $rates[$from] ?? 1.0;
        $toRate = $rates[$to] ?? 1.0;

        // Base cross rate calculation
        return $toRate / $fromRate;
    }

    /**
     * Remove the expense.
     */
    public function destroy(Expense $expense)
    {
        if (!$expense->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $expense->delete();

        return response()->json([
            'success' => true,
            'message' => 'Expense removed successfully.'
        ]);
    }
}
