<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\TripActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityFeedController extends Controller
{
    /**
     * GET /api/v1/trips/{trip}/feed?page=1&per_page=25
     * Returns a paginated, reverse-chronological feed of trip events.
     */
    public function index(Request $request, Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $perPage = min((int) $request->query('per_page', 25), 50);

        $feed = TripActivityLog::where('trip_id', $trip->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        // Map to a clean, mobile-friendly format with emoji icons
        $items = collect($feed->items())->map(function (TripActivityLog $log) {
            return [
                'id'          => $log->id,
                'event_type'  => $log->event_type,
                'icon'        => $this->iconFor($log->event_type),
                'description' => $log->description,
                'actor_name'  => $log->actor_name,
                'meta'        => $log->meta,
                'time_ago'    => $log->created_at->diffForHumans(),
                'created_at'  => $log->created_at->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $items,
            'meta'    => [
                'total'        => $feed->total(),
                'current_page' => $feed->currentPage(),
                'last_page'    => $feed->lastPage(),
                'has_more'     => $feed->hasMorePages(),
            ],
        ]);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function iconFor(string $eventType): string
    {
        return match (true) {
            str_starts_with($eventType, 'expense')    => '💸',
            str_starts_with($eventType, 'split')      => '🧾',
            str_starts_with($eventType, 'itinerary')  => '📅',
            str_starts_with($eventType, 'checklist')  => '✅',
            str_starts_with($eventType, 'member')     => '👤',
            str_starts_with($eventType, 'document')   => '📎',
            str_starts_with($eventType, 'note')       => '📝',
            str_starts_with($eventType, 'booking')    => '🎫',
            default                                   => '📌',
        };
    }
}
