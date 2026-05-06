<?php

namespace App\Services;

use App\Models\TripActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ActivityLogService
{
    /**
     * Log a trip-scoped event.
     *
     * @param  int    $tripId
     * @param  string $eventType   e.g. "expense.created"
     * @param  string $description Human-readable, e.g. "Sarah added ₹450 for Dinner"
     * @param  array  $meta        Optional extra context
     */
    public static function log(int $tripId, string $eventType, string $description, array $meta = []): void
    {
        try {
            $userId = Auth::id();
            $actorName = Auth::user()?->name ?? 'A member';

            TripActivityLog::create([
                'trip_id'     => $tripId,
                'user_id'     => $userId,
                'actor_name'  => $actorName,
                'event_type'  => $eventType,
                'description' => $description,
                'meta'        => $meta ?: null,
            ]);
        } catch (\Throwable $e) {
            // Never let a logging failure break the main operation
            Log::warning('ActivityLogService failed to write log', [
                'trip_id'    => $tripId,
                'event_type' => $eventType,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    // ─── Convenience helpers ──────────────────────────────────────────────────

    public static function expenseCreated(int $tripId, string $description, float $amount, string $currency): void
    {
        $actorName = Auth::user()?->name ?? 'A member';
        self::log($tripId, 'expense.created',
            "{$actorName} added {$currency} " . number_format($amount, 2) . " for \"{$description}\"",
            ['amount' => $amount, 'currency' => $currency]
        );
    }

    public static function expenseDeleted(int $tripId, string $description): void
    {
        $actorName = Auth::user()?->name ?? 'A member';
        self::log($tripId, 'expense.deleted',
            "{$actorName} removed expense \"{$description}\"");
    }

    public static function memberJoined(int $tripId, string $memberName): void
    {
        self::log($tripId, 'member.joined',
            "{$memberName} joined the trip 🎉");
    }

    public static function memberLeft(int $tripId, string $memberName): void
    {
        self::log($tripId, 'member.left',
            "{$memberName} left the trip");
    }

    public static function itineraryUpdated(int $tripId, string $dayTheme): void
    {
        $actorName = Auth::user()?->name ?? 'A member';
        self::log($tripId, 'itinerary.updated',
            "{$actorName} updated the itinerary for \"{$dayTheme}\"");
    }

    public static function checklistChecked(int $tripId, string $itemName): void
    {
        $actorName = Auth::user()?->name ?? 'A member';
        self::log($tripId, 'checklist.checked',
            "{$actorName} checked off \"{$itemName}\"");
    }

    public static function splitCreated(int $tripId, string $description, float $totalAmount, string $currency, int $memberCount): void
    {
        $actorName = Auth::user()?->name ?? 'A member';
        self::log($tripId, 'split.created',
            "{$actorName} split {$currency} " . number_format($totalAmount, 2) . " for \"{$description}\" across {$memberCount} people",
            ['amount' => $totalAmount, 'currency' => $currency, 'member_count' => $memberCount]
        );
    }
}
