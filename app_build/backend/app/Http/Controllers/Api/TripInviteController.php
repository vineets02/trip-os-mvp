<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TripInviteController extends Controller
{
    /**
     * Generate (or refresh) a 7-day invite code for a trip.
     * Only the trip owner can generate a code.
     */
    public function generate(Request $request, Trip $trip)
    {
        $this->ensureOwner($trip);

        $trip->update([
            'invite_code'   => strtoupper(Str::random(8)),
            'invite_expiry' => now()->addDays(7),
        ]);

        return response()->json([
            'success'     => true,
            'message'     => 'Invite code generated. Valid for 7 days.',
            'invite_code' => $trip->invite_code,
            'expires_at'  => $trip->invite_expiry,
        ]);
    }

    /**
     * Join a trip using an invite code.
     * POST /api/v1/trips/join  { "invite_code": "ABCD1234" }
     */
    public function join(Request $request)
    {
        $request->validate([
            'invite_code' => ['required', 'string', 'max:20'],
        ]);

        $trip = Trip::where('invite_code', strtoupper(trim($request->invite_code)))->first();

        if (!$trip) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid invite code. Please check and try again.',
            ], 404);
        }

        if ($trip->invite_expiry && $trip->invite_expiry->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'This invite code has expired. Ask the trip owner to generate a new one.',
            ], 410);
        }

        $userId = Auth::id();

        // Already a member?
        if ($trip->users()->where('user_id', $userId)->exists()) {
            return response()->json([
                'success' => true,
                'message' => 'You are already a member of this trip.',
                'data'    => $trip,
            ]);
        }

        // Attach as editor
        $trip->users()->attach($userId, ['role' => 'editor']);

        return response()->json([
            'success' => true,
            'message' => 'You have successfully joined the trip!',
            'data'    => $trip->load('users'),
        ], 201);
    }

    /**
     * List all members of a trip with their roles.
     * GET /api/v1/trips/{trip}/members
     */
    public function members(Request $request, Trip $trip)
    {
        $this->ensureAccess($trip);

        $currentUserId = Auth::id();

        $members = $trip->users()->get()->map(function (User $user) use ($currentUserId) {
            return [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'avatar_url' => $user->profile_photo_url ?? null,
                'role'       => $user->pivot->role,
                'joined_at'  => $user->pivot->created_at,
                'is_me'      => $user->id === $currentUserId,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $members,
        ]);
    }

    /**
     * Remove a member from the trip.
     * Only the owner can remove others. Any member can remove themselves (leave).
     * DELETE /api/v1/trips/{trip}/members/{user}
     */
    public function removeMember(Request $request, Trip $trip, User $user)
    {
        $currentUserId = Auth::id();

        // Self-leave is always allowed
        $isSelf = ($user->id === $currentUserId);

        if (!$isSelf) {
            $this->ensureOwner($trip);
        }

        // Cannot remove the owner of the trip
        $targetRole = $trip->users()->where('user_id', $user->id)->first()?->pivot?->role;
        if ($targetRole === 'owner' && !$isSelf) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot remove the trip owner.',
            ], 403);
        }

        $trip->users()->detach($user->id);

        $message = $isSelf ? 'You have left the trip.' : 'Member removed from the trip.';

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function ensureAccess(Trip $trip): void
    {
        abort_unless(
            $trip->users()->where('user_id', Auth::id())->exists(),
            403,
            'You do not have access to this trip.'
        );
    }

    private function ensureOwner(Trip $trip): void
    {
        $membership = $trip->users()->where('user_id', Auth::id())->first();
        abort_unless(
            $membership && $membership->pivot->role === 'owner',
            403,
            'Only the trip owner can perform this action.'
        );
    }
}

