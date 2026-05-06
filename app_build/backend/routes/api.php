<?php

// use App\Http\Controllers\Api\Ai\BudgetController;
// use App\Http\Controllers\Api\Ai\ItineraryController;
// use App\Http\Controllers\Api\Ai\PackingController;
use App\Http\Controllers\Api\ActivityFeedController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ChecklistController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EmergencyContactController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\TripController;
use App\Http\Controllers\Api\TripDayController;
use App\Http\Controllers\Api\Ai\TripAiController;
use App\Http\Controllers\Api\Ai\SmartSplitController;
use App\Http\Controllers\Api\Ai\CrisisGuardianController;
use App\Http\Controllers\Api\Ai\DiscoveryController;
use App\Http\Controllers\Api\TripInviteController;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public routes
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth/Profile
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::patch('/profile', [ProfileController::class, 'update']);
        Route::post('/profile/photo', [ProfileController::class, 'uploadPhoto']);
        Route::delete('/profile/photo', [ProfileController::class, 'deletePhoto']);
        Route::patch('/profile/password', [ProfileController::class, 'changePassword']);
        Route::delete('/profile', [ProfileController::class, 'destroy']);

        // Devices
        Route::post('/devices', [DeviceController::class, 'store']);

        // Trips
        Route::get('/trips', [TripController::class, 'index']);
        Route::post('/trips', [TripController::class, 'store']);
        Route::get('/trips/{trip}', [TripController::class, 'show']);
        Route::patch('/trips/{trip}', [TripController::class, 'update']);
        Route::delete('/trips/{trip}', [TripController::class, 'destroy']);

        // Trip Invite / Join / Members
        Route::post('/trips/{trip}/invite/generate', [TripInviteController::class, 'generate']);
        Route::post('/trips/join', [TripInviteController::class, 'join']);
        Route::get('/trips/{trip}/members', [TripInviteController::class, 'members']);
        Route::delete('/trips/{trip}/members/{user}', [TripInviteController::class, 'removeMember']);



        // Trip Days
        Route::get('/trips/{trip}/days', [TripDayController::class, 'index']);
        Route::post('/trips/{trip}/days', [TripDayController::class, 'store']);
        Route::patch('/days/{day}', [TripDayController::class, 'update']);
        Route::delete('/days/{day}', [TripDayController::class, 'destroy']);

        // Itinerary / Activities
        Route::post('/days/{day}/activities', [ActivityController::class, 'store']);
        Route::patch('/activities/{activity}', [ActivityController::class, 'update']);
        Route::delete('/activities/{activity}', [ActivityController::class, 'destroy']);

        // Expenses
        Route::get('/trips/{trip}/expenses', [ExpenseController::class, 'index']);
        Route::post('/trips/{trip}/expenses', [ExpenseController::class, 'store']);
        Route::patch('/expenses/{expense}', [ExpenseController::class, 'update']);
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy']);

        // Checklist
        Route::get('/trips/{trip}/checklist', [ChecklistController::class, 'index']);
        Route::post('/trips/{trip}/checklist', [ChecklistController::class, 'store']);
        Route::patch('/checklist/{item}', [ChecklistController::class, 'update']);
        Route::delete('/checklist/{item}', [ChecklistController::class, 'destroy']);

        // Bookings
        Route::get('/trips/{trip}/bookings', [BookingController::class, 'index']);
        Route::post('/trips/{trip}/bookings', [BookingController::class, 'store']);
        Route::patch('/bookings/{booking}', [BookingController::class, 'update']);
        Route::delete('/bookings/{booking}', [BookingController::class, 'destroy']);

        // Vault - Documents
        Route::get('/trips/{trip}/documents', [DocumentController::class, 'index']);
        Route::post('/trips/{trip}/documents', [DocumentController::class, 'store']);
        Route::get('/documents/{document}/download', [DocumentController::class, 'download']);
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy']);

        // Vault - Notes
        Route::get('/trips/{trip}/notes', [NoteController::class, 'index']);
        Route::post('/trips/{trip}/notes', [NoteController::class, 'store']);
        Route::patch('/notes/{note}', [NoteController::class, 'update']);
        Route::delete('/notes/{note}', [NoteController::class, 'destroy']);

        // Vault - Emergency Contacts
        Route::get('/trips/{trip}/emergency-contacts', [EmergencyContactController::class, 'index']);
        Route::post('/trips/{trip}/emergency-contacts', [EmergencyContactController::class, 'store']);
        Route::patch('/emergency-contacts/{contact}', [EmergencyContactController::class, 'update']);
        Route::delete('/emergency-contacts/{contact}', [EmergencyContactController::class, 'destroy']);

        // Reminders
        Route::get('/trips/{trip}/reminders', [ReminderController::class, 'index']);
        Route::post('/trips/{trip}/reminders', [ReminderController::class, 'store']);
        Route::patch('/reminders/{reminder}', [ReminderController::class, 'update']);
        Route::delete('/reminders/{reminder}', [ReminderController::class, 'destroy']);


        // AI - Trip Scoped (TripAiController)
        Route::post('/trips/{trip}/ai/itinerary/suggest', [TripAiController::class, 'itinerarySuggest']);
        Route::post('/trips/{trip}/ai/packing/suggest', [TripAiController::class, 'packingSuggest']);
        Route::post('/trips/{trip}/ai/budget/forecast', [TripAiController::class, 'budgetForecast']);
        Route::post('/trips/{trip}/ai/flight/suggest', [TripAiController::class, 'flightSuggest']);

        // AI - Smart Split (Phase 2)
        Route::post('/trips/{trip}/ai/split/parse', [SmartSplitController::class, 'parse']);
        Route::post('/trips/{trip}/ai/split/save', [SmartSplitController::class, 'save']);
        Route::get('/trips/{trip}/ai/split/balances', [SmartSplitController::class, 'balances']);
        Route::post('/splits/{split}/settle', [SmartSplitController::class, 'settle']);

        // AI - Crisis Guardian (Phase 3)
        Route::post('/trips/{trip}/ai/crisis/simulate', [CrisisGuardianController::class, 'simulate']);

        // AI - Discovery (Seeds)
        Route::get('/trips/{trip}/ai/discovery/suggest', [DiscoveryController::class, 'suggest']);

        // AI - General
        Route::post('/ai/currency-detect', [\App\Http\Controllers\Api\Ai\DestinationController::class, 'detectCurrency']);

        // Activity Feed (Phase 4)
        Route::get('/trips/{trip}/feed', [ActivityFeedController::class, 'index']);

        // Superadmin Stats (New)
        Route::middleware('superadmin')->prefix('admin')->group(function () {
            Route::get('/stats/summary', [\App\Http\Controllers\Api\Superadmin\StatsController::class, 'summary']);
            Route::get('/stats/ai-usage', [\App\Http\Controllers\Api\Superadmin\StatsController::class, 'aiUsage']);
            Route::get('/stats/user-growth', [\App\Http\Controllers\Api\Superadmin\StatsController::class, 'userGrowth']);
        });

        // Developer / Testing (Remove in production or gate with specific IP/secret)
        Route::post('/dev/promote', function (Request $request) {
            $request->user()->update(['role' => 'superadmin']);
            return response()->json(['success' => true, 'message' => 'You are now a superadmin.']);
        });

    });
});
